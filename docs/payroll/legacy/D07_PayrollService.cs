using Ems.Hris.Service;
using System;
using System.Collections.Generic;
using System.Linq;
using System.Text;
using System.Threading.Tasks;
using RedExpress.Helper.Utility;
using RedExpress.Helper.Errors;
using RedExpress.Helper.Data;
using RedExpress.Helper.Linq;
using System.Collections;
using Ems.Hris.Data;
using Ems.Hris.Entity;
using Ems.Hris.Model;
using RedExpress.Interface;
using Ems.Hris.Util;
using RedExpress.CalcEngine;
using System.Diagnostics;
using RedExpress.Helper.Setting;
using System.Text.RegularExpressions;
using Ems.Hris.M02;
using System.Data;

namespace Ems.Hris.M07
{
    public class D07_PayrollService : ModelService
    {
        #region Properties

        #endregion

        #region Constructors

        public D07_PayrollService()
        {
            EntityType = typeof(D07_Payroll);
            ModelType = typeof(D07_PayrollModel);
            DeletionMode = DeletionMode.MarkDelete;
        }

        #endregion

        #region Operations

        public override IList GetList(PageDataInfo pageInfo)
        {
            using (DataAccessHelper helper = new DataAccessHelper())
            {
                AddParentSelectionField(helper, pageInfo, D04_Employee.FieldNames.EmployeeName,
                    D07_PayrollModel.FieldNames.EmployeeName, D07_PayrollModel.FieldNames.EmployeeID);

                AddParentSelectionField(helper, pageInfo, D04_Employee.FieldNames.Code,
                    D07_PayrollModel.FieldNames.EmployeeCode, D07_PayrollModel.FieldNames.EmployeeID);

                AddParentSelectionField(helper, pageInfo, D04_EmployeeModel.FieldNames.Picture,
                    D07_PayrollModel.FieldNames.Picture, D07_PayrollModel.FieldNames.EmployeeID);

                if (pageInfo != null && pageInfo.FilterFields != null)
                {
                    var filterPayrollMonth = pageInfo.FilterFields.Where(s => s.Name == D07_PayrollModel.FieldNames.PayrollMonth).FirstOrDefault();
                    if (filterPayrollMonth != null && filterPayrollMonth.FilterValue1 != null)
                    {
                        var payrollMonth = filterPayrollMonth.FilterValue1.TryGetValue<DateTime>();
                        filterPayrollMonth.FilterValue1 = payrollMonth.AddDays(1 - payrollMonth.Day);
                    }
                }
            }

            return base.GetList(pageInfo);
        }

        #endregion

        #region CalculatePayroll

        public void CalculatePayroll(Guid userID, DateTime payrollMonth,
            Guid[] listOrgStructureID, Guid[] listEmployeeID, Guid[] listPayrollGroupID,
            Guid[] listPayrollTableID, Guid processID)
        {
            using (DataAccessHelper processHelper = new DataAccessHelper())
            {
                #region Tạo D02_Process

                string messageError = string.Empty;
                processHelper.WithoutLogTracking = true;
                processHelper.WithoutCodeGeneration = true;
                processHelper.WithoutDataValidation = true;
                processHelper.AutoDetectChangesEnabled = false;
                var processService = new D02_ProcessService();

                var processInfo = processService.CreateProcess(processHelper,
                    userID, payrollMonth, listOrgStructureID, listEmployeeID,
                    processID, OtherResource.D07_PayrollCalculation.ToString());

                #endregion

                if (processInfo != null && processInfo.Status == ProcessStatus.Processing.ToString())
                {
                    try
                    {
                        #region Khởi tạo dữ liệu theo điều kiện tính

                        object lockObject = new object();//Chạy Parallel không bị xung đột
                        payrollMonth = payrollMonth.Date.AddDays(1 - payrollMonth.Day);

                        var attendanceQueryable = processHelper.CreateQueryable<D06_Attendance>(userID, s =>
                            s.AttendanceMonth.HasValue && s.AttendanceMonth == payrollMonth);

                        if (listOrgStructureID != null && listOrgStructureID.Count() > 0)
                        {
                            attendanceQueryable = attendanceQueryable.Where(s => s.D04_WorkHistory != null && s.D04_WorkHistory.OrgStructureID.HasValue
                                && listOrgStructureID.Contains(s.D04_WorkHistory.OrgStructureID.Value));
                        }

                        if (listEmployeeID != null && listEmployeeID.Count() > 0)
                        {
                            attendanceQueryable = attendanceQueryable.Where(s => s.D04_WorkHistory != null && s.D04_WorkHistory.EmployeeID.HasValue
                                && listEmployeeID.Contains(s.D04_WorkHistory.EmployeeID.Value));
                        }

                        if (listPayrollGroupID != null && listPayrollGroupID.Count() > 0)
                        {
                            attendanceQueryable = attendanceQueryable.Where(s => s.D04_WorkHistory != null && s.D04_WorkHistory.PayrollGroupID.HasValue
                                && listPayrollGroupID.Contains(s.D04_WorkHistory.PayrollGroupID.Value));
                        }

                        if (listPayrollTableID != null && listPayrollTableID.Count() > 0)
                        {
                            attendanceQueryable = attendanceQueryable.Where(s => s.D04_WorkHistory != null && s.D04_WorkHistory.PayrollTableID.HasValue
                                && listPayrollTableID.Contains(s.D04_WorkHistory.PayrollTableID.Value));
                        }

                        #endregion

                        var listAllWorkHistoryID = attendanceQueryable.Where(s => s.WorkHistoryID.HasValue).Select(s => s.WorkHistoryID).Distinct().ToArray();

                        if (listAllWorkHistoryID != null && listAllWorkHistoryID.Count() > 0)
                        {
                            #region Khởi tạo dữ liệu

                            var listAllPayrollGroupID = attendanceQueryable.Where(s => s.D04_WorkHistory != null && s.D04_WorkHistory.PayrollGroupID.HasValue)
                                .Select(d => d.D04_WorkHistory.PayrollGroupID.Value).Distinct().ToArray();

                            int totalRowCount = listAllWorkHistoryID.Count();
                            int processedRowCount = 0;
                            int pageSize = 100;

                            if (AppSettings.PayrollPageSize > 0)
                            {
                                pageSize = AppSettings.PayrollPageSize;
                            }

                            DateTime fromDate = payrollMonth.Date;//Đầu tháng, cuối tháng
                            DateTime toDate = fromDate.AddMonths(1).AddSeconds(-1);
                            DateTime midMonth = new DateTime(toDate.Year, toDate.Month, 15); //Ngày 15 giữa tháng

                            //Khai báo cấu hình chạy song song
                            var parallelOptions = new ParallelOptions
                            {
                                //Nếu cần debug thì tạm set về 1
                                MaxDegreeOfParallelism = -1
                            };

                            var formulaQueryable = processHelper.CreateQueryable<D07_Formula>(Guid.Empty);

                            if (listAllPayrollGroupID != null && listAllPayrollGroupID.Count() > 0)
                            {
                                formulaQueryable = formulaQueryable.Where(s => (s.PayrollGroupID.HasValue
                                    && listAllPayrollGroupID.Contains(s.PayrollGroupID.Value))
                                    || (s.IsAllPayrollGroup.HasValue && s.IsAllPayrollGroup == true));
                            }

                            var listFormula = formulaQueryable
                               .Select(s => new
                               {
                                   s.ID,
                                   s.Code,
                                   s.PayrollGroupID,
                                   s.OrderNo,
                                   s.Formula,
                                   s.IsAllPayrollGroup,
                                   s.FormulaType,
                                   s.IsSavePayroll,
                                   s.IsGetBack,
                                   s.MonthGetBack
                               }).ToArray();

                            var listFormulaGetBack = listFormula.Where(s => s.IsGetBack.HasValue && s.IsGetBack == true && s.MonthGetBack.HasValue).ToArray();

                            var listDisciplineType = processHelper.CreateQueryable<C04_DisciplineType>(Guid.Empty)
                                .Select(d => new
                                {
                                    d.ID,
                                    d.Code
                                }).ToArray();

                            var listOvertimeType = processHelper.CreateQueryable<C06_OvertimeType>(Guid.Empty)
                                .Select(d => new
                                {
                                    d.ID,
                                    d.Code,
                                    d.OvertimeType
                                }).ToArray();

                            var listLeaveType = processHelper.CreateQueryable<C06_LeaveType>(Guid.Empty)
                                .Select(d => new
                                {
                                    d.ID,
                                    d.Code
                                }).ToArray();

                            var listUsualAllowance = processHelper.CreateQueryable<C07_UsualAllowance>(Guid.Empty)
                                .Select(d => new
                                {
                                    d.ID,
                                    d.Code
                                }).ToArray();

                            var listPosition = processHelper.CreateQueryable<C04_Position>(Guid.Empty)
                                .Select(d => new
                                {
                                    d.ID,
                                    d.Code
                                }).ToArray();

                            var listJobTitle = processHelper.CreateQueryable<C04_JobTitle>(Guid.Empty)
                               .Select(d => new
                               {
                                   d.ID,
                                   d.Code
                               }).ToArray();

                            var listPayrollGroup = processHelper.CreateQueryable<C07_PayrollGroup>(Guid.Empty)
                               .Select(d => new
                               {
                                   d.ID,
                                   d.Code
                               }).ToArray();

                            var listPayrollTable = processHelper.CreateQueryable<C07_PayrollTable>(Guid.Empty)
                               .Select(d => new
                               {
                                   d.ID,
                                   d.Code
                               }).ToArray();

                            var listLocation = processHelper.CreateQueryable<D03_Location>(Guid.Empty)
                               .Select(d => new
                               {
                                   d.ID,
                                   d.Code
                               }).ToArray();

                            var listC07UnusualAllowance = processHelper.CreateQueryable<C07_UnusualAllowance>(Guid.Empty, s => !string.IsNullOrEmpty(s.Code))
                               .Select(d => new
                               {
                                   d.ID,
                                   d.Code,
                                   d.Formula
                               }).ToArray();

                            var subtract6Month = fromDate.AddMonths(-6);

                            var listHoliday = processHelper.CreateQueryable<D06_Holiday>(Guid.Empty, s => s.HolidayDate.HasValue
                                && s.HolidayDate >= subtract6Month && s.HolidayDate <= toDate
                                || (s.C03_Country != null && s.C03_Country.Code == AppSettings.CountryCode))
                                .Select(s => new
                                {
                                    s.ID,
                                    s.Code,
                                    CountryCode = s.C03_Country.Code,
                                    s.HolidayDate,
                                    s.HolidayType
                                }).ToArray();

                            var countHoliday = listHoliday.Where(s => s.HolidayDate >= fromDate && s.HolidayDate <= toDate
                                && !string.IsNullOrEmpty(s.HolidayType) && s.HolidayType == HolidayType.Holiday.ToString()).Count();

                            var listPluralityType = AppHelper.GetEnumDataInfo(typeof(PluralityType)).Select(s => s.Name).ToList();

                            var listC07ProductGroupType = processHelper.CreateQueryable<C07_ProductGroupType>(Guid.Empty)
                                .Select(s => new
                                {
                                    s.ID,
                                    s.Code,
                                    s.ProductGroupTypeName
                                }).ToArray();

                            var listPlurality = processHelper.CreateQueryable<D04_Plurality>(Guid.Empty, s => s.DateEffective.HasValue && s.DateEffective <= toDate
                                && (!s.DateExpiry.HasValue || (s.DateExpiry.HasValue && s.DateExpiry >= fromDate)) && s.OrgStructureID.HasValue)
                                .Select(s => new
                                {
                                    s.ID,
                                    s.EmployeeID,
                                    s.OrgStructureID,
                                    s.DateEffective,
                                    s.DateExpiry,
                                    s.BonusAmount,
                                    s.PluralityType,
                                    s.IsMain,
                                    s.ProductivityType
                                }).ToArray();

                            var listC07Product = processHelper.CreateQueryable<C07_Product>(Guid.Empty)
                                .Select(s => new
                                {
                                    s.ID,
                                    s.Code
                                }).ToArray();

                            var listShift = processHelper.CreateQueryable<C06_Shift>(Guid.Empty)
                                .Select(s => new
                                {
                                    s.ID,
                                    s.Code
                                }).ToArray();

                            var c08MinSalary = processHelper.CreateQueryable<C08_MinSalary>(Guid.Empty, s =>
                                s.DateEffective.HasValue && s.DateEffective <= payrollMonth)
                                .OrderByDescending(s => s.DateEffective).FirstOrDefault();

                            var c08InsConfigRate = processHelper.CreateQueryable<C08_ConfigRate>(Guid.Empty, s =>
                               s.DateEffect.HasValue && s.DateEffect <= payrollMonth)
                               .OrderByDescending(s => s.DateEffect).FirstOrDefault();


                            var listExchangeRate = processHelper.CreateQueryable<C03_ExchangeRate>(Guid.Empty, s =>
                                s.DateEffect.HasValue && s.DateEffect <= payrollMonth && !string.IsNullOrEmpty(s.Code))
                                .GroupBy(s => s.Code).Select(s => s.OrderByDescending(d => d.DateEffect).FirstOrDefault())
                                .Select(s => new
                                {
                                    s.ID,
                                    s.Code,
                                    s.DateEffect,
                                    s.ExchangeRate
                                }).ToArray();

                            var listC07UsualAllowance = processHelper.CreateQueryable<C07_UsualAllowance>(Guid.Empty)
                                .Select(s => new
                                {
                                    s.ID,
                                    s.Code,
                                    s.UsualAllowanceName
                                }).ToArray();

                            #endregion

                            #region Tạo các phần tử mặc định

                            //Cấu hình số lần thay đổi lương cho 1 người trong cùng 1 tháng có thể có trong công thức lương
                            int salaryHistoryPerMonth = SettingManager.TryGetSetting<int>(AppConstants.SalaryHistoryPerMonth);
                            var listLeaveTypeCode = listLeaveType.Where(d => !string.IsNullOrWhiteSpace(d.Code)).Select(d => d.Code).ToList();
                            var listOvertimeTypeCode = listOvertimeType.Where(d => !string.IsNullOrWhiteSpace(d.Code)).Select(d => d.Code).ToList();
                            var listDisciplineTypeCode = listDisciplineType.Where(d => !string.IsNullOrWhiteSpace(d.Code)).Select(d => d.Code).ToList();
                            var listUnusualAllowanceCode = listC07UnusualAllowance.Select(d => d.Code).ToList();
                            var listC07ProductGroupTypeCode = listC07ProductGroupType.Where(s => !string.IsNullOrEmpty(s.Code)).Select(s => s.Code).ToList();
                            var listC07ProductCode = listC07Product.Where(s => !string.IsNullOrEmpty(s.Code)).Select(s => s.Code).ToList();
                            var listShiftCode = listShift.Where(s => !string.IsNullOrEmpty(s.Code)).Select(s => s.Code).ToList();
                            var listExchangeRateCode = listExchangeRate.Where(d => !string.IsNullOrWhiteSpace(d.Code)).Select(d => d.Code).ToList();
                            var listC07UsualAllowanceCode = listC07UsualAllowance.Select(d => d.Code).ToList();

                            var listDefaultElement = CreateDefaultElements(salaryHistoryPerMonth, listLeaveTypeCode,
                                listOvertimeTypeCode, listUnusualAllowanceCode, listDisciplineTypeCode,
                                listPluralityType, listC07ProductGroupTypeCode, listC07ProductCode, listShiftCode,
                                listExchangeRateCode, listC07UsualAllowanceCode);

                            var listDefaultElementUnusual = CreateDefaultElements();

                            #endregion

                            foreach (var listSelectedWorkHistoryID in listAllWorkHistoryID.Chunk(pageSize))
                            {
                                processHelper.ReleaseContext();//reset context để get được value mới
                                processInfo = processHelper.CreateQueryable<D02_Process>(Guid.Empty, d => d.ID == processID).FirstOrDefault();

                                if (processInfo != null)
                                {
                                    if (processInfo.Status == ProcessStatus.Processing.ToString())
                                    {
                                        using (DataAccessHelper helper = new DataAccessHelper())
                                        {
                                            helper.AutoDetectChangesEnabled = false;
                                            helper.WithoutDataValidation = true;
                                            helper.WithoutCodeGeneration = true;
                                            helper.WithoutLogTracking = true;

                                            #region Tải dữ liệu cho từng page phân trang

                                            var listWorkHistory = helper.CreateQueryable<D04_WorkHistory>(Guid.Empty, s => listSelectedWorkHistoryID.Contains(s.ID))
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.DateEffective,
                                                    s.PayrollGroupID,
                                                    s.PayrollTableID,
                                                    s.PositionID,
                                                    s.JobTitleID,
                                                    s.LocationID,
                                                    s.OrgStructureID,
                                                    OrgStructureCode = s.D03_OrgStructure.Code,
                                                    EmpLevelBonusRate = s.C04_EmployeeLevel.BonusRate,
                                                    EmpLevelCode = s.C04_EmployeeLevel.Code,
                                                    LaborFormBonusRate = s.C04_LaborForm.BonusRate,
                                                    LaborFormCode = s.C04_LaborForm.Code,
                                                    JobTitleBonusRate = s.C04_JobTitle.BonusRate,
                                                    JobTitleCode = s.C04_JobTitle.Code,
                                                    PositionCode = s.C04_Position.Code,
                                                    PayrollGroupCode = s.C07_PayrollGroup.Code,
                                                    PayrollTableCode = s.C07_PayrollTable.Code,
                                                    LocationCode = s.D03_Location.Code,
                                                    s.D04_Employee.Code,
                                                    s.D04_Employee.SocicalInsNoJoin,
                                                    s.D04_Employee.DateQuit,
                                                    s.D04_Employee.DateEmployment,
                                                    s.D04_Employee.DOB,
                                                    s.D04_Employee.DateEndProbation,
                                                    s.D04_Employee.Gender,
                                                    s.D04_Employee.TerminationType
                                                }).ToArray();

                                            var listAttendance = helper.CreateQueryable<D06_Attendance>(Guid.Empty, d => d.AttendanceMonth == payrollMonth
                                                && d.WorkHistoryID.HasValue && listSelectedWorkHistoryID.Contains(d.WorkHistoryID.Value))
                                                .Select(d => new
                                                {
                                                    d.ID,
                                                    d.EmployeeID,
                                                    d.WorkHistoryID,
                                                    d.AttendanceMonth,
                                                    d.StdWorkDay,
                                                    d.SickDayRemain,
                                                    d.SickDayTaken,
                                                    d.AnlDayAddin,
                                                    d.AnlDayAvailable,
                                                    d.AnlDayRemain,
                                                    d.AnlDayUsing,
                                                    d.LateEarlyCount,
                                                    d.LateHours,
                                                    d.EarlyHours,
                                                    d.RealWorkDay,
                                                    d.PaidWorkDay,
                                                    d.UnPaidLeaveHours,
                                                    d.NightShiftHours,
                                                    d.LeaveTypeID1,
                                                    d.LeaveTypeID2,
                                                    d.LeaveTypeID3,
                                                    d.LeaveTypeID4,
                                                    d.LeaveTypeID5,
                                                    d.LeaveTypeID6,
                                                    d.LeaveHours1,
                                                    d.LeaveHours2,
                                                    d.LeaveHours3,
                                                    d.LeaveHours4,
                                                    d.LeaveHours5,
                                                    d.LeaveHours6,
                                                    d.OvertimeTypeID1,
                                                    d.OvertimeTypeID2,
                                                    d.OvertimeTypeID3,
                                                    d.OvertimeTypeID4,
                                                    d.OvertimeTypeID5,
                                                    d.OvertimeTypeID6,
                                                    d.OvertimeTypeID7,
                                                    d.OvertimeTypeID8,
                                                    d.OvertimeHours1,
                                                    d.OvertimeHours2,
                                                    d.OvertimeHours3,
                                                    d.OvertimeHours4,
                                                    d.OvertimeHours5,
                                                    d.OvertimeHours6,
                                                    d.OvertimeHours7,
                                                    d.OvertimeHours8,
                                                    d.PaidLeaveHours,
                                                    d.WeekendHours,
                                                    d.WeekendNightHours,
                                                    d.HolidayHours,
                                                    d.HolidayNightHours
                                                }).ToArray();

                                            var listAttendanceID = listAttendance.Select(d => d.ID).ToArray();
                                            var listAttendanceItem = helper.CreateQueryable<D06_AttendanceItem>(Guid.Empty,
                                                d => d.AttendanceID.HasValue && listAttendanceID.Contains(d.AttendanceID.Value))
                                                .Select(d => new
                                                {
                                                    d.AttendanceID,
                                                    d.AttendanceDate,
                                                    d.EarlyMinRound,
                                                    d.LateMinRound,
                                                    d.LateEarlyCount,
                                                    d.WorkHours,
                                                    d.WorkPaidHours,
                                                    d.UnPaidLeaveHours,
                                                    d.PaidLeaveHours,
                                                    d.NightShiftHours,
                                                    d.LeaveHours1,
                                                    d.LeaveHours2,
                                                    d.LeaveHours3,
                                                    d.OvertimeHours1,
                                                    d.OvertimeHours2,
                                                    d.OvertimeHours3,
                                                    d.OvertimeHours4,
                                                    d.LeaveTypeID1,
                                                    d.LeaveTypeID2,
                                                    d.LeaveTypeID3,
                                                    d.OvertimeTypeID1,
                                                    d.OvertimeTypeID2,
                                                    d.OvertimeTypeID3,
                                                    d.OvertimeTypeID4,
                                                    d.C06_Shift.IsNightShift,
                                                    ShiftCode = d.C06_Shift.Code,
                                                    d.ShiftID,
                                                    d.PregnancyHours,
                                                    d.WeekendHours,
                                                    d.WeekendNightHours,
                                                    d.HolidayHours,
                                                    d.HolidayNightHours
                                                }).ToArray();

                                            var listSelectedEmpID = listWorkHistory.Where(s => s.EmployeeID.HasValue).Select(s => s.EmployeeID).Distinct().ToArray();
                                            var listBasicSalary = helper.CreateQueryable<D07_BasicSalary>(Guid.Empty, d => d.DateEffective <= toDate
                                                && listSelectedEmpID.Contains(d.EmployeeID.Value)).GroupBy(d => d.EmployeeID).SelectMany(d =>
                                                d.OrderByDescending(p => p.DateEffective).Take(salaryHistoryPerMonth))
                                                .Select(d => new
                                                {
                                                    d.ID,
                                                    d.EmployeeID,
                                                    d.DateEffective,
                                                    d.BasicSalary,
                                                    d.PersonalRate,
                                                    d.AllowanceValue1,
                                                    d.AllowanceValue2,
                                                    d.AllowanceValue3,
                                                    d.AllowanceValue4,
                                                    d.AllowanceValue5,
                                                    d.AllowanceValue6,
                                                    d.AllowanceValue7,
                                                    d.AllowanceValue8,
                                                    d.AllowanceValue9
                                                }).ToList();

                                            var listInsuranceSalary = helper.CreateQueryable<D07_InsuranceSalary>(Guid.Empty, d => d.DateEffective <= toDate
                                                && listSelectedEmpID.Contains(d.EmployeeID.Value)).GroupBy(d => d.EmployeeID)
                                                .Select(d => d.OrderByDescending(p => p.DateEffective).FirstOrDefault())
                                                .Select(d => new
                                                {
                                                    d.ID,
                                                    d.EmployeeID,
                                                    d.DateEffective,
                                                    d.InsuranceSalary,
                                                    d.InsuranceRate
                                                }).ToArray();

                                            var disciplineQueryable = helper.CreateQueryable<D04_Discipline>(Guid.Empty, s => s.EmployeeID.HasValue
                                                && s.DateStart.HasValue && s.DateEnd.HasValue && s.DateStart <= toDate && s.DateEnd >= fromDate);

                                            var listDiscipline = disciplineQueryable.Where(s => listSelectedEmpID.Contains(s.EmployeeID.Value))
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.DateViolation,
                                                    s.DateStart,
                                                    s.DateEnd,
                                                    DisciplineTypeCode = s.C04_DisciplineType.Code,
                                                    FaultTypeCode = s.C04_FaultType.Code
                                                }).ToArray();

                                            var listRelative = helper.CreateQueryable<D04_Relative>(Guid.Empty, s => s.EmployeeID.HasValue && listSelectedEmpID.Contains(s.EmployeeID.Value)
                                                && (!s.DateCreate.HasValue || (s.DateCreate.HasValue && s.DateCreate <= toDate)))
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.IsDependent,
                                                    s.DateEffective,
                                                    s.DateExpiry,
                                                    s.DateOfBirth,
                                                    s.RelationType
                                                }).ToArray();

                                            var listD07UnusualAllowance = helper.CreateQueryable<D07_UnusualAllowance>(Guid.Empty, s => s.EmployeeID.HasValue
                                                && listSelectedEmpID.Contains(s.EmployeeID.Value) && s.DateStart.HasValue && s.DateEnd.HasValue
                                                && s.DateStart <= toDate && s.DateEnd >= fromDate)
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.Amount,
                                                    s.DateStart,
                                                    s.DateEnd,
                                                    s.UnusualAllowanceID,
                                                    s.Description
                                                }).ToArray();

                                            var listD07UsualAllowance = helper.CreateQueryable<D07_UsualAllowance>(Guid.Empty, s => s.EmployeeID.HasValue
                                                && listSelectedEmpID.Contains(s.EmployeeID.Value) && s.DateStart.HasValue && s.DateStart <= fromDate)
                                                .GroupBy(s => new { s.EmployeeID, s.UsualAllowanceID })
                                                .Select(s => s.OrderByDescending(d => d.DateStart).FirstOrDefault())
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.Amount,
                                                    s.DateStart,
                                                    s.DateEnd,
                                                    s.UsualAllowanceID,
                                                    s.Description
                                                }).ToArray();

                                            var listInsuranceMonthly = helper.CreateQueryable<D08_InsuranceMonthly>(Guid.Empty,
                                                d => d.InsuranceMonth == payrollMonth && d.EmployeeID.HasValue
                                                && listSelectedEmpID.Contains(d.EmployeeID.Value))
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.InsuranceMonth,
                                                    s.EmpSocialInsAmount,
                                                    s.EmpHealthInsAmount,
                                                    s.EmpUnemployAmount,
                                                    s.ComSocialInsAmount,
                                                    s.ComHealthInsAmount,
                                                    s.ComUnemployAmount
                                                }).ToArray();

                                            var listD10Attendance = helper.CreateQueryable<D10_Attendance>(Guid.Empty, s => s.EmployeeID.HasValue
                                                && listSelectedEmpID.Contains(s.EmployeeID) && s.DateClass.HasValue && s.DateClass >= fromDate && s.DateClass <= toDate)
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.DateClass,
                                                    s.TotalHours
                                                }).ToArray();

                                            var listMaternity = helper.CreateQueryable<D06_Maternity>(Guid.Empty, s => s.EmployeeID.HasValue
                                                && listSelectedEmpID.Contains(s.EmployeeID.Value) && s.DateStart.HasValue && s.DateStart >= fromDate)
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.DateStart,
                                                    s.DateEnd
                                                }).ToArray();

                                            var listPluOrgStructureID = listPlurality.Where(s => s.OrgStructureID.HasValue
                                                && s.EmployeeID.HasValue && listSelectedEmpID.Contains(s.EmployeeID.Value))
                                                .Select(s => s.OrgStructureID).Distinct().ToArray();

                                            var listHistoryOrgID = listWorkHistory.Where(s => s.OrgStructureID.HasValue).Select(s => s.OrgStructureID).Distinct().ToArray();

                                            var productAnalysisQueryable = helper.CreateQueryable<D07_ProductAnalysis>(Guid.Empty, s => s.PayrollMonth == payrollMonth);

                                            var listProductAnalysis = productAnalysisQueryable.Where(s => ((s.EmployeeID.HasValue && listSelectedEmpID.Contains(s.EmployeeID.Value))
                                                || (s.OrgStructureID.HasValue && listHistoryOrgID.Contains(s.OrgStructureID)) || (s.D04_WorkHistory != null
                                                && s.D04_WorkHistory.OrgStructureID.HasValue && listHistoryOrgID.Contains(s.D04_WorkHistory.OrgStructureID)))
                                                && !string.IsNullOrEmpty(s.AnalysisType))
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.OrgStructureID,
                                                    s.AnalysisType,
                                                    HisOrgStructureID = s.D04_WorkHistory.OrgStructureID,
                                                    s.EmployeeID,
                                                    s.Amount1,
                                                    s.Amount2,
                                                    s.Amount3,
                                                    s.Amount4,
                                                    s.Amount5,
                                                    s.Amount6,
                                                    s.Amount7,
                                                    s.Amount8,
                                                    s.PaidWorkHours,
                                                    s.TotalLeaveHours,
                                                    s.TotalOvertimeHours,
                                                    s.Efficiency,
                                                    s.EfficiencyRequest,
                                                    s.D04_Employee.DateQuit,
                                                    s.D04_Employee.TerminationType
                                                }).ToArray();

                                            var listPluProductAnalysis = productAnalysisQueryable.Where(s => s.OrgStructureID.HasValue
                                                && listPluOrgStructureID.Contains(s.OrgStructureID) && !string.IsNullOrEmpty(s.AnalysisType)
                                                && s.AnalysisType == ProductAnalysisType.Department.ToString())
                                                .GroupBy(s => s.OrgStructureID)
                                                .Select(s => new
                                                {
                                                    s.Key,
                                                    TotalGSDLineManage = s.Sum(d => d.Amount3),
                                                    TotalHoursLineManage = s.Sum(d => d.PaidWorkHours)
                                                                         + s.Sum(d => d.TotalOvertimeHours)
                                                                         + s.Sum(d => d.TotalTrainHours),
                                                    TotalGSDLineLeader = s.Sum(d => d.Amount4),
                                                    TotalGSDSupervisor = s.Sum(d => d.Amount5),
                                                    TotalGSDManager = s.Sum(d => d.Amount6)
                                                }).ToArray();

                                            var listPluProductAnalysisEmpGroup = productAnalysisQueryable.Where(s => s.D04_WorkHistory != null
                                                && s.D04_WorkHistory.OrgStructureID.HasValue && listPluOrgStructureID.Contains(s.D04_WorkHistory.OrgStructureID)
                                                && !string.IsNullOrEmpty(s.AnalysisType) && s.AnalysisType == ProductAnalysisType.EmployeeGroup.ToString())
                                                .GroupBy(s => s.D04_WorkHistory.OrgStructureID)
                                                .Select(s => new
                                                {
                                                    s.Key,
                                                    TotalEmployeeManage = s.Count(),
                                                    TotalEmpFailEfficiencyManage = s.Where(d => d.Efficiency * 100 < d.EfficiencyRequest).Count(),
                                                    TotalWalkedOffLineManage = s.Where(d => d.EmployeeID.HasValue && d.D04_Employee != null
                                                        && d.D04_Employee.DateQuit.HasValue && d.D04_Employee.DateQuit >= fromDate
                                                        && d.D04_Employee.DateQuit <= toDate && !string.IsNullOrEmpty(d.D04_Employee.TerminationType)
                                                        && d.D04_Employee.TerminationType == TerminationType.WalkedOff.ToString())
                                                        .Select(d => d.EmployeeID).Distinct().Count(),
                                                    TotalEmployeeQuitManage = s.Where(d => d.EmployeeID.HasValue && d.D04_Employee != null
                                                        && d.D04_Employee.DateQuit.HasValue && d.D04_Employee.DateQuit >= fromDate
                                                        && d.D04_Employee.DateQuit <= toDate).Count()
                                                }).ToArray();

                                            var listEmployeeGroupByOrg = helper.CreateQueryable<D04_Employee>(Guid.Empty, s => s.OrgStructureID.HasValue
                                                && s.DateQuit.HasValue && s.DateQuit >= fromDate && s.DateQuit <= toDate
                                                && !string.IsNullOrEmpty(s.TerminationType) && s.TerminationType == TerminationType.WalkedOff.ToString()
                                                && listPluOrgStructureID.Contains(s.OrgStructureID)).GroupBy(s => s.OrgStructureID)
                                                .Select(s => new
                                                {
                                                    s.Key,
                                                    TotalWalkedOffOrgManage = s.Count()
                                                }).ToArray();

                                            var listEfficiency = helper.CreateQueryable<D07_Efficiency>(Guid.Empty, s => s.DateFrom.HasValue && s.DateTo.HasValue
                                                && s.DateFrom <= payrollMonth && s.DateTo >= payrollMonth).ToArray();

                                            var listAnalysisEmployeeID = listProductAnalysis.Select(s => s.EmployeeID).Distinct().ToArray();

                                            var listDisciplineByProductAnalysis = disciplineQueryable.Where(s => listAnalysisEmployeeID.Contains(s.EmployeeID.Value)
                                                && s.DateStart.HasValue && s.DateStart >= fromDate && s.DateStart <= toDate)
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    DisciplineTypeCode = s.C04_DisciplineType.Code,
                                                    FaultTypeCode = s.C04_FaultType.Code
                                                }).ToArray();

                                            var productGroupDetailQueryable = helper.CreateQueryable<D07_ProductGroupDetail>(Guid.Empty,
                                                s => s.D07_ProductGroup != null && s.D07_ProductGroup.MonthYear.HasValue && s.D07_ProductGroup.MonthYear == payrollMonth);

                                            var listProductGroupDetail = productGroupDetailQueryable.Where(s =>
                                                s.EmployeeID.HasValue && listSelectedEmpID.Contains(s.EmployeeID.Value))
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.AmoutSalary,
                                                    s.AmoutSalary2,
                                                    s.D07_ProductGroup.ProductGroupTypeID,
                                                    s.D07_ProductGroup.OrgStructureID
                                                }).ToArray();

                                            var listPluOtherOrgID = listPlurality.Where(s => s.OrgStructureID.HasValue && s.EmployeeID.HasValue
                                                && listSelectedEmpID.Contains(s.EmployeeID.Value) && !string.IsNullOrEmpty(s.PluralityType)
                                                && s.PluralityType == PluralityType.Other.ToString() && s.IsMain.GetBoolean() == true)
                                                .Select(s => s.OrgStructureID).Distinct().ToArray();

                                            var listProductGroupOther = helper.CreateQueryable<D07_ProductGroup>(Guid.Empty, s => s.MonthYear.HasValue && s.MonthYear == payrollMonth
                                                && s.C07_ProductGroupType != null && !string.IsNullOrEmpty(s.C07_ProductGroupType.Code)
                                                && s.C07_ProductGroupType.Code == AppSettings.ProductGroupTypeCodeOther)
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.OrgStructureID,
                                                    s.SalaryBudget2
                                                }).ToArray();

                                            var pluOtherEmployeeID = listPlurality.Where(s => s.OrgStructureID.HasValue
                                                && listPluOtherOrgID.Contains(s.OrgStructureID) && s.EmployeeID.HasValue)
                                                .Select(s => s.EmployeeID).Distinct().ToArray();

                                            var listProductGroupOtherID = listProductGroupOther.Select(s => s.ID).ToArray();
                                            var listProductGroupDetailOther = productGroupDetailQueryable.Where(s => s.ProductGroupID.HasValue
                                                && listProductGroupOtherID.Contains(s.ProductGroupID.Value)
                                                && s.EmployeeID.HasValue && pluOtherEmployeeID.Contains(s.EmployeeID))
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.AmoutSalary
                                                }).ToArray();

                                            var listProductGroupDetailTransfer = helper.CreateQueryable<D07_ProductGroupDetail>(Guid.Empty, s => s.D07_ProductGroup != null
                                                && s.D07_ProductGroup.MonthTransfer.HasValue && s.D07_ProductGroup.MonthTransfer == payrollMonth
                                                && s.EmployeeID.HasValue && listSelectedEmpID.Contains(s.EmployeeID.Value)).Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.AmoutSalary,
                                                    s.AmoutSalary2,
                                                    s.D07_ProductGroup.ProductGroupTypeID,
                                                    s.D07_ProductGroup.OrgStructureID
                                                }).ToArray();

                                            var listEmpKPI = helper.CreateQueryable<D11_EmpKPI>(Guid.Empty, s => s.DateFrom.HasValue && s.DateTo.HasValue
                                                && s.DateFrom <= payrollMonth && s.DateTo >= payrollMonth
                                                && s.EmployeeID.HasValue && listSelectedEmpID.Contains(s.EmployeeID.Value)
                                                && !string.IsNullOrEmpty(s.KPIType) && s.KPIType == KPIEmpType.KPIEmpTypeMonth.ToString())
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.RatingID,
                                                    s.C11_Rating.Point,
                                                    s.FinalResult
                                                }).ToArray();

                                            var listProductPersonal = helper.CreateQueryable<D07_ProductPersonal>(Guid.Empty, s => s.EmployeeID.HasValue && listSelectedEmpID.Contains(s.EmployeeID)
                                                && s.WorkDate.HasValue && s.WorkDate >= fromDate && s.WorkDate <= toDate)
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.ProductID,
                                                    s.Quantity
                                                }).ToArray();

                                            var listEmpKPIs = helper.CreateQueryable<D11_EmpKPIs>(Guid.Empty, s => !string.IsNullOrEmpty(s.PeriodType) && s.PeriodType == DeptKPIType.DeptKPIMonth.ToString()
                                                && s.DateTo.HasValue && s.DateTo >= fromDate && s.DateTo <= toDate
                                                && s.EmployeeID.HasValue && listSelectedEmpID.Contains(s.EmployeeID))
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.FinalResult
                                                }).ToArray();

                                            var listHisOrgStructureID = listWorkHistory.Where(s => s.OrgStructureID.HasValue).Select(s => s.OrgStructureID).Distinct().ToArray();
                                            var listDeptKPIsMonth = helper.CreateQueryable<D11_DeptKPIs>(Guid.Empty, s => s.OrgStructureID.HasValue && listHisOrgStructureID.Contains(s.OrgStructureID)
                                                && s.DateTo.HasValue && s.DateTo >= fromDate && s.DateTo <= toDate
                                                && !string.IsNullOrEmpty(s.PeriodType) && s.PeriodType == DeptKPIType.DeptKPIMonth.ToString())
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.OrgStructureID,
                                                    s.FinalResult
                                                }).ToArray();

                                            var listPointDuty = helper.CreateQueryable<D06_PointDuty>(Guid.Empty, s => s.EmployeeID.HasValue && listSelectedEmpID.Contains(s.EmployeeID)
                                                && s.DateFrom.HasValue && s.DateTo.HasValue && s.DateFrom <= toDate && s.DateTo >= fromDate
                                                && !string.IsNullOrEmpty(s.Status) && s.Status == ApprovedStatus.Approved.ToString())
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.DateFrom,
                                                    s.DateTo,
                                                    s.EmployeeID
                                                }).ToArray();

                                            var listPayrollGetBack = new D07_Payroll[] { };
                                            if (listFormulaGetBack != null && listFormulaGetBack.Count() > 0)
                                            {
                                                var minMonthGetBack = listFormulaGetBack.OrderBy(s => s.MonthGetBack).Select(s => s.MonthGetBack.GetInteger()).FirstOrDefault();
                                                var dateGetBack = payrollMonth.AddMonths(-minMonthGetBack);
                                                dateGetBack = dateGetBack.AddDays(1 - dateGetBack.Day);

                                                listPayrollGetBack = helper.CreateQueryable<D07_Payroll>(Guid.Empty, s =>
                                                    s.PayrollMonth.HasValue && s.PayrollMonth >= dateGetBack && s.PayrollMonth < payrollMonth
                                                    && s.EmployeeID.HasValue && listSelectedEmpID.Contains(s.EmployeeID)).ToArray();
                                            }

                                            var payrollQueryable = helper.CreateQueryable<D07_Payroll>(Guid.Empty, d => d.PayrollMonth.HasValue && d.PayrollMonth == payrollMonth
                                                && d.EmployeeID.HasValue && listSelectedEmpID.Contains(d.EmployeeID.Value));

                                            var listPayrollID = payrollQueryable.Select(d => d.ID).ToArray();
                                            var payrollItemQueryable = helper.CreateQueryable<D07_PayrollDetail>(Guid.Empty,
                                                d => d.PayrollID.HasValue && listPayrollID.Contains(d.PayrollID.Value));

                                            if (!helper.CheckLock(userID, payrollQueryable.ToArray())
                                                && !helper.CheckLock(userID, payrollItemQueryable.ToArray()))
                                            {
                                                var deletedItemCount = helper.DeleteObject(payrollItemQueryable);
                                                var deletedCount = helper.DeleteObject(payrollQueryable);
                                            }

                                            #endregion

                                            #region Tổng hợp lương cho từng page phân trang

                                            Parallel.ForEach(listWorkHistory, parallelOptions, (workHistory) =>
                                            {
                                                if (workHistory.PayrollGroupID.HasValue)
                                                {
                                                    var listFormulaByEmployee = listFormula.Where(d => d.PayrollGroupID == workHistory.PayrollGroupID
                                                        || d.IsAllPayrollGroup == true).OrderBy(d => d.OrderNo).ToArray();

                                                    if (listFormulaByEmployee != null && listFormulaByEmployee.Count() > 0)
                                                    {
                                                        var listAttendanceByEmployee = listAttendance.Where(d => d.WorkHistoryID == workHistory.ID).ToArray();

                                                        var listElement = listDefaultElement.ToDictionary(d => d.Key, d => d.Value);
                                                        var listElementUnusual = listDefaultElementUnusual.ToDictionary(d => d.Key, d => d.Value);

                                                        if (listAttendanceByEmployee != null && listAttendanceByEmployee.Count() > 0)
                                                        {
                                                            #region Khởi tạo D07_Payroll

                                                            var payroll = new D07_Payroll
                                                            {
                                                                ID = Guid.NewGuid(),
                                                                EmployeeID = workHistory.EmployeeID,
                                                                PayrollMonth = payrollMonth
                                                            };

                                                            lock (lockObject)
                                                            {
                                                                helper.AddObject(payroll);
                                                            }

                                                            payroll.WorkHistoryID = workHistory.ID;

                                                            #endregion

                                                            D07_PayrollDetail payrollDetail = null;
                                                            RedCalcEngine calcEngine = new RedCalcEngine();
                                                            calcEngine.Variables = listElement;
                                                            int totalPayrollElement = 200;
                                                            int payrollElementIndex = 0;
                                                            int payrollIsSaveIndex = 0;

                                                            RedCalcEngine calcEngineUnusual = new RedCalcEngine();
                                                            calcEngineUnusual.Variables = listElementUnusual;

                                                            foreach (var formula in listFormulaByEmployee)
                                                            {
                                                                #region Các phần tử lương lấy từ hồ sơ nhân viên

                                                                if (formula.Formula.Contains(PayrollElement.EmployeeCode.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.EmployeeCode.ToString(), workHistory.Code);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.SocicalInsNoJoin.ToString()))
                                                                {
                                                                    if (workHistory.SocicalInsNoJoin.GetBoolean() == true)
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.SocicalInsNoJoin.ToString(), 1);
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.Gender.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.Gender.ToString(), workHistory.Gender);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.LaborFormCode.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.LaborFormCode.ToString(), workHistory.LaborFormCode);
                                                                }

                                                                if (workHistory.DateQuit.HasValue)
                                                                {
                                                                    if (formula.Formula.Contains(PayrollElement.DateQuit.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.DateQuit.ToString(), workHistory.DateQuit);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.IsTerminal.ToString()))
                                                                    {
                                                                        if (workHistory.DateQuit >= fromDate && workHistory.DateQuit <= toDate)
                                                                        {
                                                                            UpdateElement(listElement, PayrollElement.IsTerminal.ToString(), 1);
                                                                        }
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.IsAfter15Terminal.ToString()))
                                                                    {
                                                                        if (workHistory.DateQuit > midMonth && workHistory.DateQuit <= toDate)
                                                                        {
                                                                            UpdateElement(listElement, PayrollElement.IsAfter15Terminal.ToString(), 1);
                                                                        }
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.IsNextWFromTerminal.ToString()))
                                                                    {
                                                                        if (workHistory.DateQuit == toDate.AddDays(1).Date)
                                                                        {
                                                                            UpdateElement(listElement, PayrollElement.IsNextWFromTerminal.ToString(), 1);
                                                                        }
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.IsWalkedOff.ToString()))
                                                                    {
                                                                        if (workHistory.DateQuit >= fromDate && workHistory.DateQuit <= toDate
                                                                            && !string.IsNullOrEmpty(workHistory.TerminationType)
                                                                            && workHistory.TerminationType == TerminationType.WalkedOff.ToString())
                                                                        {
                                                                            UpdateElement(listElement, PayrollElement.IsWalkedOff.ToString(), 1);
                                                                        }
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.DOB.ToString()))
                                                                {
                                                                    if (workHistory.DOB.HasValue)
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.DOB.ToString(), workHistory.DOB);

                                                                        if (workHistory.DOB >= fromDate && workHistory.DOB <= toDate)
                                                                        {
                                                                            UpdateElement(listElement, PayrollElement.IsBirth.ToString(), true);
                                                                        }
                                                                        else
                                                                        {
                                                                            UpdateElement(listElement, PayrollElement.IsBirth.ToString(), false);
                                                                        }
                                                                    }
                                                                }

                                                                if (workHistory.DateEndProbation.HasValue)
                                                                {
                                                                    if (formula.Formula.Contains(PayrollElement.DateEndProbation.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.DateEndProbation.ToString(), workHistory.DateEndProbation);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.IsProbation.ToString()))
                                                                    {
                                                                        int valueProbation = 0;

                                                                        if (workHistory.DateEndProbation >= fromDate && workHistory.DateEndProbation <= midMonth)
                                                                        {
                                                                            valueProbation = 2;
                                                                        }
                                                                        else if (workHistory.DateEndProbation >= fromDate)
                                                                        {
                                                                            valueProbation = 1;
                                                                        }

                                                                        UpdateElement(listElement, PayrollElement.IsProbation.ToString(), valueProbation);
                                                                    }
                                                                }

                                                                if (workHistory.DateEmployment.HasValue)
                                                                {
                                                                    if (formula.Formula.Contains(PayrollElement.DateEmployment.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.DateEmployment.ToString(), workHistory.DateEmployment);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.SeniorityMonth.ToString()))
                                                                    {
                                                                        int seniorityMonth = (payrollMonth.Year - workHistory.DateEmployment.Value.Year) * 12
                                                                                           + payrollMonth.Month - workHistory.DateEmployment.Value.Month + 1;

                                                                        UpdateElement(listElement, PayrollElement.SeniorityMonth.ToString(), seniorityMonth);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.IsFirstMonth.ToString()))
                                                                    {
                                                                        var dateEmployment = workHistory.DateEmployment.Value.AddDays(1 - workHistory.DateEmployment.Value.Day);

                                                                        if (workHistory.DateEmployment.Value.Day == 1)
                                                                        {
                                                                            UpdateElement(listElement, PayrollElement.IsFirstMonth.ToString(), 1);
                                                                        }
                                                                        else if (workHistory.DateEmployment.Value.Day == 2)
                                                                        {
                                                                            if (dateEmployment.DayOfWeek == DayOfWeek.Sunday
                                                                                || listHoliday.Any(s => s.HolidayDate.HasValue && s.HolidayDate == dateEmployment))
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.IsFirstMonth.ToString(), 1);
                                                                            }
                                                                        }
                                                                        else if (workHistory.DateEmployment.Value.Day == 3)
                                                                        {
                                                                            if ((dateEmployment.DayOfWeek == DayOfWeek.Sunday
                                                                                && listHoliday.Any(s => s.HolidayDate.HasValue && s.HolidayDate == (dateEmployment.AddDays(1))))
                                                                                || (listHoliday.Any(s => s.HolidayDate.HasValue && s.HolidayDate == dateEmployment)
                                                                                && (listHoliday.Any(s => s.HolidayDate.HasValue && s.HolidayDate == dateEmployment.AddDays(1))
                                                                                || dateEmployment.AddDays(1).DayOfWeek == DayOfWeek.Sunday)))
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.IsFirstMonth.ToString(), 1);
                                                                            }
                                                                        }
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.ChildrenCount.ToString()))
                                                                {
                                                                    int childrenCount = 0;

                                                                    var listChildrenByEmp = listRelative.Where(s => s.EmployeeID == workHistory.EmployeeID && !string.IsNullOrEmpty(s.RelationType)
                                                                        && s.RelationType == RelativeType.Child.ToString()).ToArray();

                                                                    foreach (var item in listChildrenByEmp)
                                                                    {
                                                                        if (!string.IsNullOrWhiteSpace(item.DateOfBirth))
                                                                        {
                                                                            var arrayDateOfBirth = item.DateOfBirth.Split('-').ToArray();

                                                                            if (arrayDateOfBirth.Count() == 3)
                                                                            {
                                                                                var dateOfBirth = new DateTime(arrayDateOfBirth[0].TryGetValue<int>(), arrayDateOfBirth[1].TryGetValue<int>(), arrayDateOfBirth[2].TryGetValue<int>());

                                                                                if (dateOfBirth.AddYears(6) >= midMonth)
                                                                                {
                                                                                    childrenCount++;
                                                                                }
                                                                            }
                                                                        }
                                                                    }

                                                                    UpdateElement(listElement, PayrollElement.ChildrenCount.ToString(), childrenCount);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.ChildrenSupportCount.ToString()))
                                                                {
                                                                    int childrenSupportCount = 0;
                                                                    var dateStart = fromDate.AddDays(1);
                                                                    var dateEnd = toDate.AddDays(1);

                                                                    if (dateStart.DayOfWeek == DayOfWeek.Sunday)
                                                                    {
                                                                        dateStart = fromDate.AddDays(2);
                                                                    }

                                                                    if (dateEnd.DayOfWeek == DayOfWeek.Sunday)
                                                                    {
                                                                        dateEnd = toDate.AddDays(2);
                                                                    }

                                                                    var masternity = listMaternity.Where(s => s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID
                                                                        && s.DateStart >= dateStart && s.DateStart <= dateEnd).FirstOrDefault();

                                                                    if (masternity != null)
                                                                    {
                                                                        var listChildrenByEmp = listRelative.Where(s => s.EmployeeID == workHistory.EmployeeID && !string.IsNullOrEmpty(s.RelationType)
                                                                            && s.RelationType == RelativeType.Child.ToString()).ToArray();

                                                                        foreach (var item in listChildrenByEmp)
                                                                        {
                                                                            if (!string.IsNullOrWhiteSpace(item.DateOfBirth))
                                                                            {
                                                                                var arrayDateOfBirth = item.DateOfBirth.Split('-').ToArray();

                                                                                if (arrayDateOfBirth.Count() == 3)
                                                                                {
                                                                                    var dateOfBirth = new DateTime(arrayDateOfBirth[0].TryGetValue<int>(), arrayDateOfBirth[1].TryGetValue<int>(), arrayDateOfBirth[2].TryGetValue<int>());

                                                                                    if (masternity.DateStart > dateOfBirth && masternity.DateStart < dateOfBirth.AddYears(6))
                                                                                    {
                                                                                        DateTime maternytyStart = masternity.DateStart.Value;
                                                                                        DateTime maternytyEnd = dateOfBirth.AddYears(6);

                                                                                        if (masternity.DateEnd.HasValue && masternity.DateEnd < dateOfBirth.AddYears(6))
                                                                                        {
                                                                                            maternytyEnd = masternity.DateEnd.Value;
                                                                                        }

                                                                                        if (maternytyStart.Day > 15)
                                                                                        {
                                                                                            maternytyStart = maternytyStart.AddMonths(1);
                                                                                        }

                                                                                        if (maternytyEnd.Day <= 15)
                                                                                        {
                                                                                            maternytyEnd = maternytyEnd.AddMonths(-1);
                                                                                        }

                                                                                        childrenSupportCount += (maternytyEnd.Year - maternytyStart.Year) * 12
                                                                                                             + maternytyEnd.Month - maternytyStart.Month + 1;
                                                                                    }
                                                                                }
                                                                            }
                                                                        }

                                                                        UpdateElement(listElement, PayrollElement.ChildrenSupportCount.ToString(), childrenSupportCount);
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.DisciplineCount.ToString()))
                                                                {
                                                                    if (listDisciplineTypeCode != null && listDisciplineTypeCode.Count() > 0)
                                                                    {
                                                                        foreach (var disciplineTypeCode in listDisciplineTypeCode)
                                                                        {
                                                                            int disciplineCount = listDiscipline.Where(s => s.EmployeeID == workHistory.EmployeeID && !string.IsNullOrWhiteSpace(s.DisciplineTypeCode)
                                                                                && s.DisciplineTypeCode == disciplineTypeCode && s.DateStart.HasValue && s.DateStart >= fromDate && s.DateStart <= toDate).Count();

                                                                            UpdateElement(listElement, PayrollElement.DisciplineCount.ToString() + "_" + disciplineTypeCode, disciplineCount);
                                                                        }
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.DependantCount.ToString()))
                                                                {
                                                                    var dependantCount = listRelative.Where(s => s.EmployeeID == workHistory.EmployeeID
                                                                        && s.IsDependent.GetBoolean() == true && s.DateEffective.HasValue && s.DateEffective <= toDate
                                                                        && (!s.DateExpiry.HasValue || (s.DateExpiry.HasValue && s.DateExpiry >= fromDate))).Count();

                                                                    UpdateElement(listElement, PayrollElement.DependantCount.ToString(), dependantCount);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.OrgStructureCode.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.OrgStructureCode.ToString(), workHistory.OrgStructureCode);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.LocationCode.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.LocationCode.ToString(), workHistory.LocationCode);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.PayrollGroupCode.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.PayrollGroupCode.ToString(), workHistory.PayrollGroupCode);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.PayrollTableCode.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.PayrollTableCode.ToString(), workHistory.PayrollTableCode);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.JobTitleCode.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.JobTitleCode.ToString(), workHistory.JobTitleCode);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.PositionCode.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.PositionCode.ToString(), workHistory.PositionCode);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.EmpLevelBonusRate.GetString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.EmpLevelBonusRate.GetString(), workHistory.EmpLevelBonusRate.GetDouble());
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.EmpLevelCode.GetString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.EmpLevelCode.GetString(), workHistory.EmpLevelCode);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.LaborFormBonusRate.GetString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.LaborFormBonusRate.GetString(), workHistory.LaborFormBonusRate.GetDouble());
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.JobTitleBonusRate.GetString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.JobTitleBonusRate.GetString(), workHistory.JobTitleBonusRate.GetDouble());
                                                                }

                                                                #endregion

                                                                #region Các phần tử lấy từ module lương

                                                                var listBasicSalaryByEmp = listBasicSalary.Where(s => s.EmployeeID == workHistory.EmployeeID).ToArray(); //Hỗ trợ tối đa 2 mức lương
                                                                if (listBasicSalaryByEmp != null && listBasicSalaryByEmp.Count() > 0)
                                                                {
                                                                    int i = 0;
                                                                    foreach (var basicSalaryByEmp in listBasicSalaryByEmp)
                                                                    {
                                                                        i++;
                                                                        if (i == 1)
                                                                        {
                                                                            if (formula.Formula.Contains(PayrollElement.BasicSalaryNew.ToString()))
                                                                            {
                                                                                var salaryNew = !string.IsNullOrEmpty(basicSalaryByEmp.BasicSalary) ? basicSalaryByEmp.BasicSalary.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.BasicSalaryNew.ToString(), salaryNew);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.PersonalRateNew.ToString()))
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.PersonalRateNew.ToString(), basicSalaryByEmp.PersonalRate.GetDouble());
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue1.ToString()))
                                                                            {
                                                                                var allowance1Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue1) ? basicSalaryByEmp.AllowanceValue1.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue1.ToString(), allowance1Value);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue2.ToString()))
                                                                            {
                                                                                var allowance2Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue2) ? basicSalaryByEmp.AllowanceValue2.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue2.ToString(), allowance2Value);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue3.ToString()))
                                                                            {
                                                                                var allowance3Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue3) ? basicSalaryByEmp.AllowanceValue3.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue3.ToString(), allowance3Value);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue4.ToString()))
                                                                            {
                                                                                var allowance4Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue4) ? basicSalaryByEmp.AllowanceValue4.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue4.ToString(), allowance4Value);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue5.ToString()))
                                                                            {
                                                                                var allowance5Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue5) ? basicSalaryByEmp.AllowanceValue5.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue5.ToString(), allowance5Value);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue6.ToString()))
                                                                            {
                                                                                var allowance6Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue6) ? basicSalaryByEmp.AllowanceValue6.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue6.ToString(), allowance6Value);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue7.ToString()))
                                                                            {
                                                                                var allowance7Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue7) ? basicSalaryByEmp.AllowanceValue7.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue7.ToString(), allowance7Value);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue8.ToString()))
                                                                            {
                                                                                var allowance8Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue8) ? basicSalaryByEmp.AllowanceValue8.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue8.ToString(), allowance8Value);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue9.ToString()))
                                                                            {
                                                                                var allowance9Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue9) ? basicSalaryByEmp.AllowanceValue9.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue9.ToString(), allowance9Value);
                                                                            }
                                                                        }
                                                                        else if (i == 2)
                                                                        {
                                                                            if (formula.Formula.Contains(PayrollElement.BasicSalaryOld.ToString()))
                                                                            {
                                                                                var salaryOld = !string.IsNullOrEmpty(basicSalaryByEmp.BasicSalary) ? basicSalaryByEmp.BasicSalary.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.BasicSalaryOld.ToString(), salaryOld);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.PersonalRateOld.ToString()))
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.PersonalRateOld.ToString(), basicSalaryByEmp.PersonalRate.GetDouble());
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue1Old.ToString()))
                                                                            {
                                                                                var allowance1Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue1) ? basicSalaryByEmp.AllowanceValue1.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue1Old.ToString(), allowance1Value);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue2Old.ToString()))
                                                                            {
                                                                                var allowance2Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue2) ? basicSalaryByEmp.AllowanceValue2.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue2Old.ToString(), allowance2Value);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue3Old.ToString()))
                                                                            {
                                                                                var allowance3Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue3) ? basicSalaryByEmp.AllowanceValue3.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue3Old.ToString(), allowance3Value);

                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue4Old.ToString()))
                                                                            {
                                                                                var allowance4Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue4) ? basicSalaryByEmp.AllowanceValue4.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue4Old.ToString(), allowance4Value);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue5Old.ToString()))
                                                                            {
                                                                                var allowance5Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue5) ? basicSalaryByEmp.AllowanceValue5.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue5Old.ToString(), allowance5Value);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue6Old.ToString()))
                                                                            {
                                                                                var allowance6Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue6) ? basicSalaryByEmp.AllowanceValue6.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue6Old.ToString(), allowance6Value);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue7Old.ToString()))
                                                                            {
                                                                                var allowance7Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue7) ? basicSalaryByEmp.AllowanceValue7.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue7Old.ToString(), allowance7Value);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue8Old.ToString()))
                                                                            {
                                                                                var allowance8Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue8) ? basicSalaryByEmp.AllowanceValue8.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue8Old.ToString(), allowance8Value);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.AllowanceValue9Old.ToString()))
                                                                            {
                                                                                var allowance9Value = !string.IsNullOrEmpty(basicSalaryByEmp.AllowanceValue9) ? basicSalaryByEmp.AllowanceValue9.Decrypt().TryGetValue<double>() : 0;
                                                                                UpdateElement(listElement, PayrollElement.AllowanceValue9Old.ToString(), allowance9Value);
                                                                            }
                                                                        }
                                                                        else
                                                                        {
                                                                            continue;
                                                                        }
                                                                    }
                                                                }

                                                                var insuranceSalary = listInsuranceSalary.Where(s => s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID).FirstOrDefault();
                                                                if (insuranceSalary != null)
                                                                {
                                                                    if (formula.Formula.Contains(PayrollElement.SalaryInsurance.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.SalaryInsurance.ToString(), insuranceSalary.InsuranceSalary.GetString().TryDecrypt().TryGetValue<double>());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.InsuranceRate.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.InsuranceRate.ToString(), insuranceSalary.InsuranceRate.GetDouble());
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.LastMonth.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.LastMonth.ToString(), toDate);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.GSDMain.ToString()))
                                                                {
                                                                    var gSDMain = listProductAnalysis.Where(s => s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID
                                                                        && s.AnalysisType == ProductAnalysisType.Employee.ToString() && s.OrgStructureID == s.HisOrgStructureID)
                                                                        .Sum(s => s.Amount3.GetDouble());

                                                                    UpdateElement(listElement, PayrollElement.GSDMain.ToString(), gSDMain);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.GSDEmpFaultQuality.ToString()))
                                                                {
                                                                    var listQualityOrgID = listPlurality.Where(s => !string.IsNullOrEmpty(s.PluralityType) && s.PluralityType == PluralityType.Quality.ToString()
                                                                        && s.OrgStructureID.HasValue).Select(s => s.OrgStructureID).Distinct().ToArray();

                                                                    if (listQualityOrgID != null && listQualityOrgID.Count() > 0)
                                                                    {
                                                                        var gSDEmpFaultQuality = listProductAnalysis.Where(s => s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID
                                                                            && !string.IsNullOrEmpty(s.AnalysisType) && s.AnalysisType == ProductAnalysisType.Employee.ToString()
                                                                            && s.OrgStructureID.HasValue && listQualityOrgID.Contains(s.OrgStructureID))
                                                                            .Sum(s => s.Amount8.GetDouble());

                                                                        UpdateElement(listElement, PayrollElement.GSDEmpFaultQuality.ToString(), gSDEmpFaultQuality);
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.GSDSupport.ToString()))
                                                                {
                                                                    var gSDSupport = listProductAnalysis.Where(s => s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID
                                                                        && s.AnalysisType == ProductAnalysisType.Employee.ToString() && s.OrgStructureID != s.HisOrgStructureID)
                                                                        .Sum(s => s.Amount3.GetDouble());

                                                                    UpdateElement(listElement, PayrollElement.GSDSupport.ToString(), gSDSupport);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.GSDGroupEmp.ToString()))
                                                                {
                                                                    var toTalGSDGroup = listProductAnalysis.Where(s => s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID
                                                                        && s.AnalysisType == ProductAnalysisType.EmployeeGroup.ToString()).Sum(s => s.Amount2.GetDouble());

                                                                    UpdateElement(listElement, PayrollElement.GSDGroupEmp.ToString(), toTalGSDGroup);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.PayrollMonth.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.PayrollMonth.ToString(), payroll.PayrollMonth.GetDateTime());
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.CountDay.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.CountDay.ToString(), toDate.Date.Subtract(fromDate).TotalDays + 1);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.CountSat.ToString())
                                                                    || formula.Formula.Contains(PayrollElement.CountSun.ToString()))
                                                                {
                                                                    int countSun = 0;
                                                                    int countSat = 0;

                                                                    for (DateTime date = fromDate; date <= toDate; date = date.AddDays(1))
                                                                    {
                                                                        countSun += date.DayOfWeek == DayOfWeek.Sunday ? 1 : 0;
                                                                        countSat += date.DayOfWeek == DayOfWeek.Saturday ? 1 : 0;
                                                                    }

                                                                    UpdateElement(listElement, PayrollElement.CountSun.ToString(), countSun);
                                                                    UpdateElement(listElement, PayrollElement.CountSat.ToString(), countSat);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.EfficiencyRateRequest.ToString()))
                                                                {
                                                                    var dateInMonth = AppSettings.DateFirstSeniority.TryGetValue<DateTime>();

                                                                    if (workHistory.DateEmployment.HasValue)
                                                                    {
                                                                        if (workHistory.DateEmployment > dateInMonth)
                                                                        {
                                                                            dateInMonth = workHistory.DateEmployment.Value;
                                                                        }
                                                                    }

                                                                    var seniorityMonth = (payrollMonth.Year - dateInMonth.Year) * 12
                                                                                       + payrollMonth.Month - dateInMonth.Month + 1;

                                                                    var efficiency = listEfficiency.Where(s => s.SeniorityMonth == seniorityMonth).FirstOrDefault();
                                                                    if (efficiency != null)
                                                                    {
                                                                        var efficiencyRateRequest = efficiency.GetPropertyValue(AppConstants.Month + dateInMonth.Month);

                                                                        UpdateElement(listElement, PayrollElement.EfficiencyRateRequest.ToString(), efficiencyRateRequest);
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.UnusualAllowance.ToString()))
                                                                {
                                                                    foreach (var c07UnusualAllowance in listC07UnusualAllowance)
                                                                    {
                                                                        if (!string.IsNullOrEmpty(c07UnusualAllowance.Code))
                                                                        {
                                                                            double totalAmount = 0;

                                                                            if (!string.IsNullOrEmpty(c07UnusualAllowance.Formula))
                                                                            {
                                                                                var listD07UnusualAllowanceByEmp = listD07UnusualAllowance.Where(s => s.UnusualAllowanceID.HasValue
                                                                                    && s.UnusualAllowanceID == c07UnusualAllowance.ID && s.EmployeeID == workHistory.EmployeeID).ToArray();

                                                                                if (listD07UnusualAllowanceByEmp != null && listD07UnusualAllowanceByEmp.Count() > 0)
                                                                                {
                                                                                    foreach (var d07UnusualAllowance in listD07UnusualAllowanceByEmp)
                                                                                    {
                                                                                        if (c07UnusualAllowance.Formula.Contains(AllowanceElement.UnusualAllowanceAmount.ToString()))
                                                                                        {
                                                                                            UpdateElement(listElementUnusual, AllowanceElement.UnusualAllowanceAmount.ToString(), 0);

                                                                                            if (!string.IsNullOrEmpty(d07UnusualAllowance.Amount))
                                                                                            {
                                                                                                UpdateElement(listElementUnusual, AllowanceElement.UnusualAllowanceAmount.ToString(), d07UnusualAllowance.Amount.Decrypt().TryGetValue<double>());
                                                                                            }
                                                                                        }

                                                                                        if (c07UnusualAllowance.Formula.Contains(AllowanceElement.WorkPaidNormalShiftOver4Hour.ToString()))
                                                                                        {
                                                                                            UpdateElement(listElementUnusual, AllowanceElement.WorkPaidNormalShiftOver4Hour.ToString(), 0);

                                                                                            if (d07UnusualAllowance.DateStart.HasValue && d07UnusualAllowance.DateEnd.HasValue)
                                                                                            {
                                                                                                var attendance = listAttendance.Where(s => s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID).FirstOrDefault();
                                                                                                if (attendance != null)
                                                                                                {
                                                                                                    var workPaidHours = listAttendanceItem.Where(s => s.AttendanceDate >= d07UnusualAllowance.DateStart
                                                                                                        && s.AttendanceDate <= d07UnusualAllowance.DateEnd && s.AttendanceID.HasValue && s.AttendanceID == attendance.ID
                                                                                                        && s.WorkPaidHours.HasValue && s.WorkPaidHours > 4).Count();

                                                                                                    UpdateElement(listElementUnusual, AllowanceElement.WorkPaidNormalShiftOver4Hour.ToString(), workPaidHours);
                                                                                                }
                                                                                            }
                                                                                        }

                                                                                        var formulaUnusualAllowance = c07UnusualAllowance.Formula.GetString();
                                                                                        formulaUnusualAllowance = formulaUnusualAllowance.Replace("[", "");
                                                                                        formulaUnusualAllowance = formulaUnusualAllowance.Replace("]", "");

                                                                                        totalAmount += calcEngineUnusual.Evaluate(formulaUnusualAllowance).TryGetValue<double>();
                                                                                    }

                                                                                    UpdateElement(listElement, (PayrollElement.UnusualAllowance.ToString() + "_" + c07UnusualAllowance.Code), totalAmount);
                                                                                }
                                                                            }
                                                                            else
                                                                            {
                                                                                totalAmount = listD07UnusualAllowance.Where(s => s.UnusualAllowanceID.HasValue && s.UnusualAllowanceID == c07UnusualAllowance.ID
                                                                                    && !string.IsNullOrEmpty(s.Amount) && s.EmployeeID == workHistory.EmployeeID)
                                                                                    .Select(s => s.Amount.Decrypt().TryGetValue<double>()).Sum();

                                                                                UpdateElement(listElement, (PayrollElement.UnusualAllowance.ToString() + "_" + c07UnusualAllowance.Code), totalAmount);
                                                                            }
                                                                        }
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.UsualAllowance.ToString()))
                                                                {
                                                                    var listD07UsualAllowanceByEmp = listD07UsualAllowance.Where(s => s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID).ToArray();
                                                                    foreach (var c07UsualAllowance in listC07UsualAllowance)
                                                                    {
                                                                        if (!string.IsNullOrEmpty(c07UsualAllowance.Code))
                                                                        {
                                                                            var totalAmount = listD07UsualAllowanceByEmp.Where(s => s.UsualAllowanceID.HasValue && s.UsualAllowanceID == c07UsualAllowance.ID)
                                                                                .Sum(s => s.Amount.GetString().TryDecrypt().TryGetValue<double>());

                                                                            UpdateElement(listElement, (PayrollElement.UsualAllowance.ToString() + "_" + c07UsualAllowance.Code), totalAmount);
                                                                        }
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.UnAllowanceAllDescription.ToString()))
                                                                {
                                                                    var unAllowanceAllDescription = string.Join(",", listD07UnusualAllowance.Where(s => s.EmployeeID.HasValue
                                                                        && s.EmployeeID == workHistory.EmployeeID && !string.IsNullOrEmpty(s.Description))
                                                                        .Select(s => s.Description).ToArray());

                                                                    UpdateElement(listElement, PayrollElement.UnAllowanceAllDescription.ToString(), unAllowanceAllDescription);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.ProductGroupType.ToString()))
                                                                {
                                                                    foreach (var c07ProductGroupType in listC07ProductGroupType)
                                                                    {
                                                                        if (!string.IsNullOrEmpty(c07ProductGroupType.Code))
                                                                        {
                                                                            var sumAmoutSalary = listProductGroupDetail.Where(s => s.EmployeeID == workHistory.EmployeeID
                                                                                && s.ProductGroupTypeID == c07ProductGroupType.ID && !string.IsNullOrEmpty(s.AmoutSalary))
                                                                                .Sum(s => s.AmoutSalary.Decrypt().TryGetValue<double>());

                                                                            UpdateElement(listElement, (PayrollElement.ProductGroupType.ToString() + "_" + c07ProductGroupType.Code), sumAmoutSalary);
                                                                        }
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.ProductGroup2Type.ToString()))
                                                                {
                                                                    foreach (var c07ProductGroupType in listC07ProductGroupType)
                                                                    {
                                                                        if (!string.IsNullOrEmpty(c07ProductGroupType.Code))
                                                                        {
                                                                            var sumAmoutSalary2 = listProductGroupDetail.Where(s => s.EmployeeID == workHistory.EmployeeID
                                                                                && s.ProductGroupTypeID == c07ProductGroupType.ID && !string.IsNullOrEmpty(s.AmoutSalary2))
                                                                                .Sum(s => s.AmoutSalary2.Decrypt().TryGetValue<double>());

                                                                            UpdateElement(listElement, (PayrollElement.ProductGroup2Type.ToString() + "_" + c07ProductGroupType.Code), sumAmoutSalary2);
                                                                        }
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.TotalAmoutSalaryTransfer.ToString()))
                                                                {
                                                                    foreach (var c07ProductGroupType in listC07ProductGroupType)
                                                                    {
                                                                        if (!string.IsNullOrEmpty(c07ProductGroupType.Code))
                                                                        {
                                                                            var sumAmoutSalary = listProductGroupDetailTransfer.Where(s => s.EmployeeID == workHistory.EmployeeID
                                                                                && s.ProductGroupTypeID == c07ProductGroupType.ID && !string.IsNullOrEmpty(s.AmoutSalary))
                                                                                .Sum(s => s.AmoutSalary.Decrypt().TryGetValue<double>());

                                                                            UpdateElement(listElement, (PayrollElement.TotalAmoutSalaryTransfer.ToString() + "_" + c07ProductGroupType.Code), sumAmoutSalary);
                                                                        }
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.ProductGroupPublicType.ToString()))
                                                                {
                                                                    foreach (var c07ProductGroupType in listC07ProductGroupType)
                                                                    {
                                                                        var listPublicOrgStructureID = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID
                                                                            && s.OrgStructureID.HasValue && !string.IsNullOrEmpty(s.ProductivityType)
                                                                            && s.ProductivityType == ProductivityType.ProductivityTypePublic.ToString())
                                                                            .Select(s => s.OrgStructureID).Distinct().ToArray();

                                                                        if (listPublicOrgStructureID != null && listPublicOrgStructureID.Count() > 0)
                                                                        {
                                                                            if (!string.IsNullOrEmpty(c07ProductGroupType.Code))
                                                                            {
                                                                                var sumAmoutSalary = listProductGroupDetail.Where(s => s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID
                                                                                    && s.ProductGroupTypeID == c07ProductGroupType.ID && !string.IsNullOrEmpty(s.AmoutSalary)
                                                                                    && s.OrgStructureID.HasValue && listPublicOrgStructureID.Contains(s.OrgStructureID))
                                                                                    .Sum(s => s.AmoutSalary.Decrypt().TryGetValue<double>());

                                                                                UpdateElement(listElement, (PayrollElement.ProductGroupPublicType.ToString() + "_" + c07ProductGroupType.Code), sumAmoutSalary);
                                                                            }
                                                                        }
                                                                    }
                                                                }

                                                                var listPluralityByEmp = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID).ToArray();

                                                                if (listPluralityByEmp != null && listPluralityByEmp.Count() > 0)
                                                                {
                                                                    foreach (var pluralityType in listPluralityType)
                                                                    {
                                                                        if (formula.Formula.Contains(PayrollElement.CountLineManage.ToString()))
                                                                        {
                                                                            var countPluralityType = listPluralityByEmp.Where(s => !string.IsNullOrEmpty(s.PluralityType)
                                                                                && s.PluralityType == pluralityType).Count();

                                                                            UpdateElement(listElement, PayrollElement.CountLineManage.ToString() + "_" + pluralityType, countPluralityType);
                                                                        }
                                                                    }

                                                                    var listPluByEmpOrgID = listPluralityByEmp.Select(s => s.OrgStructureID).Distinct().ToArray();

                                                                    if (listPluByEmpOrgID != null && listPluByEmpOrgID.Count() > 0)
                                                                    {
                                                                        var listPluProductAnalysisByEmp = listPluProductAnalysis.Where(s => listPluByEmpOrgID.Contains(s.Key)).ToArray();

                                                                        if (listPluProductAnalysisByEmp != null && listPluProductAnalysisByEmp.Count() > 0)
                                                                        {
                                                                            if (formula.Formula.Contains(PayrollElement.TotalGSDLineManage.ToString()))
                                                                            {
                                                                                var totalGSDLineManage = listPluProductAnalysisByEmp.Sum(s => s.TotalGSDLineManage.GetDouble());

                                                                                UpdateElement(listElement, PayrollElement.TotalGSDLineManage.ToString(), totalGSDLineManage);
                                                                            }

                                                                            if (formula.Formula.Contains(PayrollElement.TotalHoursLineManage.ToString()))
                                                                            {
                                                                                var totalHoursLineManage = listPluProductAnalysisByEmp.Sum(s => s.TotalHoursLineManage.GetDouble());

                                                                                UpdateElement(listElement, PayrollElement.TotalHoursLineManage.ToString(), totalHoursLineManage);
                                                                            }
                                                                        }

                                                                        if (formula.Formula.Contains(PayrollElement.TotalEmployeeManage.ToString()))
                                                                        {
                                                                            var totalEmployeeManage = listPluProductAnalysisEmpGroup.Where(s => listPluByEmpOrgID.Contains(s.Key)).Sum(s => s.TotalEmployeeManage);

                                                                            UpdateElement(listElement, PayrollElement.TotalEmployeeManage.ToString(), totalEmployeeManage);
                                                                        }

                                                                        if (formula.Formula.Contains(PayrollElement.TotalEmpFailEfficiencyManage.ToString()))
                                                                        {
                                                                            var totalEmpFailEfficiencyManage = listPluProductAnalysisEmpGroup.Where(s => listPluByEmpOrgID.Contains(s.Key))
                                                                                .Sum(s => s.TotalEmpFailEfficiencyManage);

                                                                            UpdateElement(listElement, PayrollElement.TotalEmpFailEfficiencyManage.ToString(), totalEmpFailEfficiencyManage);
                                                                        }

                                                                        if (formula.Formula.Contains(PayrollElement.TotalWalkedOffLineManage.ToString()))
                                                                        {
                                                                            var totalWalkedOffLineManage = listPluProductAnalysisEmpGroup.Where(s => listPluByEmpOrgID.Contains(s.Key))
                                                                                .Sum(s => s.TotalWalkedOffLineManage);

                                                                            UpdateElement(listElement, PayrollElement.TotalEmpFailEfficiencyManage.ToString(), totalWalkedOffLineManage);
                                                                        }

                                                                        if (formula.Formula.Contains(PayrollElement.TotalEmployeeQuitManage.ToString()))
                                                                        {
                                                                            var totalEmployeeQuitManage = listPluProductAnalysisEmpGroup.Where(s => listPluByEmpOrgID.Contains(s.Key))
                                                                                .Sum(s => s.TotalEmployeeQuitManage);

                                                                            UpdateElement(listElement, PayrollElement.TotalEmployeeQuitManage.ToString(), totalEmployeeQuitManage);
                                                                        }

                                                                        if (formula.Formula.Contains(PayrollElement.TotalWalkedOffOrgManage.ToString()))
                                                                        {
                                                                            var totalWalkedOffOrgManage = listEmployeeGroupByOrg.Where(s => listPluByEmpOrgID.Contains(s.Key))
                                                                                .Sum(s => s.TotalWalkedOffOrgManage);

                                                                            UpdateElement(listElement, PayrollElement.TotalWalkedOffOrgManage.ToString(), totalWalkedOffOrgManage);
                                                                        }
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.TotalGSDLineLeader.ToString()))
                                                                    {
                                                                        var listLeaderOrgID = listPluralityByEmp.Where(s => !string.IsNullOrEmpty(s.PluralityType)
                                                                            && s.PluralityType == PluralityType.LineLeader.ToString()).Select(s => s.OrgStructureID).Distinct().ToArray();

                                                                        if (listLeaderOrgID != null && listLeaderOrgID.Count() > 0)
                                                                        {
                                                                            var totalGSDLineLeader = listPluProductAnalysis.Where(s => listLeaderOrgID.Contains(s.Key))
                                                                                .Sum(s => s.TotalGSDLineLeader.GetDouble());

                                                                            UpdateElement(listElement, PayrollElement.TotalGSDLineLeader.ToString(), totalGSDLineLeader);
                                                                        }
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.TotalGSDFaultQuality.ToString()))
                                                                    {
                                                                        var listPluralityByEmpOrgID = listPluralityByEmp.Select(s => s.OrgStructureID).Distinct().ToArray();

                                                                        if (listPluralityByEmpOrgID != null && listPluralityByEmpOrgID.Count() > 0)
                                                                        {
                                                                            var listQualityOrgID = listPlurality.Where(s => !string.IsNullOrEmpty(s.PluralityType) && s.PluralityType == PluralityType.Quality.ToString()
                                                                                && s.OrgStructureID.HasValue && listPluralityByEmpOrgID.Contains(s.OrgStructureID))
                                                                                .Select(s => s.OrgStructureID).Distinct().ToArray();

                                                                            if (listQualityOrgID != null && listQualityOrgID.Count() > 0)
                                                                            {
                                                                                var totalGSDFaultQuality = listPluProductAnalysis.Where(s => listQualityOrgID.Contains(s.Key))
                                                                                    .Sum(s => s.TotalGSDSupervisor.GetDouble());

                                                                                UpdateElement(listElement, PayrollElement.TotalGSDFaultQuality.ToString(), totalGSDFaultQuality);
                                                                            }
                                                                        }
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.IsFaultQualityLineManage.ToString()))
                                                                    {
                                                                        var listPluralityByEmpOrgID = listPluralityByEmp.Select(s => s.OrgStructureID).Distinct().ToArray();

                                                                        if (listPluralityByEmpOrgID != null && listPluralityByEmpOrgID.Count() > 0)
                                                                        {
                                                                            var listQualityOrgID = listPlurality.Where(s => !string.IsNullOrEmpty(s.PluralityType) && s.PluralityType == PluralityType.Quality.ToString()
                                                                                && s.OrgStructureID.HasValue && listPluralityByEmpOrgID.Contains(s.OrgStructureID))
                                                                                .Select(s => s.OrgStructureID).Distinct().ToArray();

                                                                            if (listQualityOrgID != null && listQualityOrgID.Count() > 0)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.IsFaultQualityLineManage.ToString(), 1);
                                                                            }
                                                                        }
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.TotalGSDSupervisor.ToString()))
                                                                    {
                                                                        var listSupervisorOrgID = listPluralityByEmp.Where(s => !string.IsNullOrEmpty(s.PluralityType)
                                                                            && s.PluralityType == PluralityType.Supervisor.ToString()).Select(s => s.OrgStructureID).Distinct().ToArray();

                                                                        if (listSupervisorOrgID != null && listSupervisorOrgID.Count() > 0)
                                                                        {
                                                                            var totalGSDSupervisor = listPluProductAnalysis.Where(s => listSupervisorOrgID.Contains(s.Key))
                                                                                .Sum(s => s.TotalGSDSupervisor.GetDouble());

                                                                            UpdateElement(listElement, PayrollElement.TotalGSDSupervisor.ToString(), totalGSDSupervisor);
                                                                        }
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.TotalGSDManager.ToString()))
                                                                    {
                                                                        var listManagerOrgID = listPluralityByEmp.Where(s => !string.IsNullOrEmpty(s.PluralityType)
                                                                            && s.PluralityType == PluralityType.Manager.ToString()).Select(s => s.OrgStructureID).Distinct().ToArray();

                                                                        if (listManagerOrgID != null && listManagerOrgID.Count() > 0)
                                                                        {
                                                                            var totalGSDManager = listPluProductAnalysis.Where(s => listManagerOrgID.Contains(s.Key))
                                                                                .Sum(s => s.TotalGSDManager.GetDouble());

                                                                            UpdateElement(listElement, PayrollElement.TotalGSDManager.ToString(), totalGSDManager);
                                                                        }
                                                                    }

                                                                    var listPluralityOther = listPluralityByEmp.Where(s => s.IsMain.GetBoolean() && !string.IsNullOrEmpty(s.PluralityType)
                                                                        && s.OrgStructureID.HasValue && s.PluralityType == PluralityType.Other.ToString()).Select(s => s.OrgStructureID).Distinct().ToArray();

                                                                    if (listPluralityOther != null && listPluralityOther.Count() > 0)
                                                                    {
                                                                        if (formula.Formula.Contains(PayrollElement.CompetBudgetOrg.ToString()))
                                                                        {
                                                                            var salaryBudget2 = listProductGroupOther.Where(s => s.OrgStructureID.HasValue && listPluralityOther.Contains(s.OrgStructureID))
                                                                                .Sum(s => s.SalaryBudget2.GetString().Decrypt().TryGetValue<double>());

                                                                            UpdateElement(listElement, PayrollElement.CompetBudgetOrg.ToString(), salaryBudget2);
                                                                        }

                                                                        if (formula.Formula.Contains(PayrollElement.TotalGSDOther.ToString()))
                                                                        {
                                                                            var listPluralityEmployeeID = listPlurality.Where(s => s.OrgStructureID.HasValue
                                                                                && listPluralityOther.Contains(s.OrgStructureID) && s.EmployeeID.HasValue
                                                                                && s.IsMain.GetBoolean() == true && !string.IsNullOrEmpty(s.PluralityType)
                                                                                && s.PluralityType == PluralityType.Other.ToString())
                                                                                .Select(s => s.EmployeeID).Distinct().ToArray();

                                                                            if (listPluralityEmployeeID != null && listPluralityEmployeeID.Count() > 0)
                                                                            {
                                                                                var totalGSDOther = listProductGroupDetailOther.Where(s => s.EmployeeID.HasValue
                                                                                    && listPluralityEmployeeID.Contains(s.EmployeeID) && !string.IsNullOrEmpty(s.AmoutSalary))
                                                                                    .Sum(s => s.AmoutSalary.Decrypt().TryGetValue<double>());

                                                                                UpdateElement(listElement, PayrollElement.TotalGSDOther.ToString(), totalGSDOther);
                                                                            }
                                                                        }
                                                                    }

                                                                    var listPluralityByEmpIsMain = listPluralityByEmp.Where(s => s.IsMain.HasValue && s.IsMain.GetBoolean() && s.OrgStructureID.HasValue)
                                                                        .Select(s => s.OrgStructureID).Distinct().ToArray();

                                                                    if (listPluralityByEmpIsMain != null && listPluralityByEmpIsMain.Count() > 0)
                                                                    {
                                                                        if (formula.Formula.Contains(PayrollElement.TotalGSDMainLineManage.ToString()))
                                                                        {
                                                                            var totalGSDLineManage = listPluProductAnalysis.Where(s => listPluralityByEmpIsMain.Contains(s.Key)).Sum(s => s.TotalGSDLineManage.GetDouble());

                                                                            UpdateElement(listElement, PayrollElement.TotalGSDMainLineManage.ToString(), totalGSDLineManage);
                                                                        }

                                                                        if (formula.Formula.Contains(PayrollElement.TotalEmployeeMainManage.ToString()))
                                                                        {
                                                                            var totalEmployeeManage = listPluProductAnalysisEmpGroup.Where(s => listPluralityByEmpIsMain.Contains(s.Key)).Sum(s => s.TotalEmployeeManage);

                                                                            UpdateElement(listElement, PayrollElement.TotalEmployeeMainManage.ToString(), totalEmployeeManage);
                                                                        }

                                                                        if (formula.Formula.Contains(PayrollElement.TotalEmpFailEfficiencyMainManage.ToString()))
                                                                        {
                                                                            var totalEmpFailEfficiencyManage = listPluProductAnalysisEmpGroup.Where(s => listPluralityByEmpIsMain.Contains(s.Key))
                                                                                .Sum(s => s.TotalEmpFailEfficiencyManage);

                                                                            UpdateElement(listElement, PayrollElement.TotalEmpFailEfficiencyMainManage.ToString(), totalEmpFailEfficiencyManage);
                                                                        }
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.Efficiency.ToString()))
                                                                {
                                                                    var efficiency = listProductAnalysis.Where(s => s.AnalysisType == ProductAnalysisType.EmployeeGroup.ToString()
                                                                        && s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID).Select(s => s.Efficiency.GetDouble()).FirstOrDefault();

                                                                    UpdateElement(listElement, PayrollElement.Efficiency.ToString(), efficiency);
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.EfficiencyRequest.ToString()))
                                                                {
                                                                    var efficiencyRequest = listProductAnalysis.Where(s => s.AnalysisType == ProductAnalysisType.EmployeeGroup.ToString()
                                                                        && s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID).Select(s => s.EfficiencyRequest.GetDouble()).FirstOrDefault();

                                                                    UpdateElement(listElement, PayrollElement.EfficiencyRequest.ToString(), efficiencyRequest);
                                                                }

                                                                if (workHistory.OrgStructureID.HasValue)
                                                                {
                                                                    if (formula.Formula.Contains(PayrollElement.ToTalGSDGroup.ToString()))
                                                                    {
                                                                        var toTalGSDGroup = listProductAnalysis.Where(s => s.AnalysisType == ProductAnalysisType.Department.ToString()
                                                                            && s.OrgStructureID.HasValue && s.OrgStructureID == workHistory.OrgStructureID).Sum(s => s.Amount2.GetDouble());

                                                                        UpdateElement(listElement, PayrollElement.ToTalGSDGroup.ToString(), toTalGSDGroup);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.TotalEmployeeInLine.ToString()))
                                                                    {
                                                                        var totalEmployeeInLine = listProductAnalysis.Where(s => s.HisOrgStructureID.HasValue && s.HisOrgStructureID == workHistory.OrgStructureID
                                                                            && s.AnalysisType == ProductAnalysisType.EmployeeGroup.ToString()).Count();

                                                                        UpdateElement(listElement, PayrollElement.TotalEmployeeInLine.ToString(), totalEmployeeInLine);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.TotalGSDInLine.ToString()))
                                                                    {
                                                                        var totalGSDInLine = listProductAnalysis.Where(s => s.AnalysisType == ProductAnalysisType.Department.ToString()
                                                                            && s.OrgStructureID.HasValue && s.OrgStructureID == workHistory.OrgStructureID).Sum(s => s.Amount3.GetDouble());

                                                                        UpdateElement(listElement, PayrollElement.TotalGSDInLine.ToString(), totalGSDInLine);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.TotalHoursInLine.ToString()))
                                                                    {
                                                                        var totalHoursInLine = listProductAnalysis.Where(s => s.AnalysisType == ProductAnalysisType.Department.ToString()
                                                                            && s.OrgStructureID.HasValue && s.OrgStructureID == workHistory.OrgStructureID)
                                                                            .Sum(s => s.PaidWorkHours.GetDouble() + s.TotalOvertimeHours.GetDouble());

                                                                        UpdateElement(listElement, PayrollElement.TotalHoursInLine.ToString(), totalHoursInLine);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.TotalDisciplineInLine.ToString()))
                                                                    {
                                                                        var listInLineEmployeeID = listProductAnalysis.Where(s => s.HisOrgStructureID.HasValue && s.HisOrgStructureID == workHistory.OrgStructureID
                                                                            && s.AnalysisType == ProductAnalysisType.EmployeeGroup.ToString())
                                                                            .Select(s => s.EmployeeID).Distinct().ToArray();

                                                                        if (listInLineEmployeeID != null && listInLineEmployeeID.Count() > 0)
                                                                        {
                                                                            var totalDisciplineInLine = listDisciplineByProductAnalysis.Where(s => listInLineEmployeeID.Contains(s.EmployeeID)
                                                                                && !string.IsNullOrEmpty(s.DisciplineTypeCode) && s.DisciplineTypeCode != AppSettings.DisciplineTypeCode).Count();

                                                                            UpdateElement(listElement, PayrollElement.TotalDisciplineInLine.ToString(), totalDisciplineInLine);
                                                                        }
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.TotalGSDWalkedOffGroupInLine.ToString()))
                                                                    {
                                                                        var listInLineEmployeeID = listProductAnalysis.Where(s => s.HisOrgStructureID.HasValue && s.HisOrgStructureID == workHistory.OrgStructureID
                                                                            && !string.IsNullOrEmpty(s.AnalysisType) && s.AnalysisType == ProductAnalysisType.EmployeeGroup.ToString()
                                                                            && s.DateQuit.HasValue && s.DateQuit >= fromDate && s.DateQuit <= toDate
                                                                            && !string.IsNullOrEmpty(s.TerminationType) && s.TerminationType == TerminationType.WalkedOff.ToString())
                                                                            .Select(s => s.EmployeeID).Distinct().ToArray();

                                                                        if (listInLineEmployeeID != null && listInLineEmployeeID.Count() > 0)
                                                                        {
                                                                            var totalGSDWalkedOffGroupInLine = listProductAnalysis.Where(s => s.EmployeeID.HasValue && listInLineEmployeeID.Contains(s.EmployeeID)
                                                                                && s.AnalysisType == ProductAnalysisType.EmployeeGroup.ToString()).Sum(s => s.Amount2.GetDouble());

                                                                            UpdateElement(listElement, PayrollElement.TotalGSDWalkedOffGroupInLine.ToString(), totalGSDWalkedOffGroupInLine);
                                                                        }
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.IsLineFaultQuality.ToString()))
                                                                    {
                                                                        if (listPlurality.Any(s => s.OrgStructureID.HasValue && s.OrgStructureID == workHistory.OrgStructureID
                                                                            && !string.IsNullOrEmpty(s.PluralityType) && s.PluralityType == PluralityType.Quality.ToString()))
                                                                        {
                                                                            UpdateElement(listElement, PayrollElement.IsLineFaultQuality.ToString(), 1);
                                                                        }
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.BonusAmountOrg.ToString()))
                                                                    {
                                                                        var bonusAmountOrg = listPlurality.Where(s => s.OrgStructureID.HasValue && s.OrgStructureID == workHistory.OrgStructureID
                                                                            && !string.IsNullOrEmpty(s.PluralityType) && s.PluralityType == PluralityType.Support.ToString())
                                                                            .Sum(s => s.BonusAmount.GetDouble());

                                                                        UpdateElement(listElement, PayrollElement.BonusAmountOrg.ToString(), bonusAmountOrg);
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.CountQualityDiscipline.ToString()))
                                                                {
                                                                    var countQualityDiscipline = listDisciplineByProductAnalysis.Where(s => s.EmployeeID.HasValue
                                                                        && s.EmployeeID == workHistory.EmployeeID && !string.IsNullOrEmpty(s.FaultTypeCode)
                                                                        && s.FaultTypeCode == AppSettings.FaultTypeCode).Count();

                                                                    UpdateElement(listElement, PayrollElement.CountQualityDiscipline.ToString(), countQualityDiscipline);
                                                                }

                                                                //Phần tử tính GetBack: lấy giá trị phần tử của tháng trước dựa vào số tháng tính lùi từ formula
                                                                if (formula.IsGetBack.GetBoolean() && formula.MonthGetBack.GetInteger() != 0)
                                                                {
                                                                    double value = 0;
                                                                    var elementGetBack = formula.Formula.Split('_').FirstOrDefault();
                                                                    var dateGetBack = payrollMonth.AddMonths(-formula.MonthGetBack.GetInteger());
                                                                    dateGetBack = dateGetBack.AddDays(1 - dateGetBack.Day);

                                                                    var payrollGetBack = listPayrollGetBack.Where(s => s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID
                                                                        && s.PayrollMonth.HasValue && s.PayrollMonth == dateGetBack).FirstOrDefault();
                                                                    if (payrollGetBack != null)
                                                                    {
                                                                        for (int i = 1; i <= 30; i++)
                                                                        {
                                                                            if (!string.IsNullOrEmpty(payrollGetBack.GetPropertyValue(AppConstants.Element + i).GetString())
                                                                                && payrollGetBack.GetPropertyValue(AppConstants.Element + i).GetString() == elementGetBack)
                                                                            {
                                                                                value = payrollGetBack.GetPropertyValue(AppConstants.Value + i).GetString().Decrypt().TryGetValue<double>();

                                                                                break;
                                                                            }
                                                                        }
                                                                    }

                                                                    UpdateElement(listElement, formula.Formula, value);
                                                                }

                                                                #region BWACO

                                                                if (formula.Formula.Contains(PayrollElement.CountProduct.ToString()))
                                                                {
                                                                    foreach (var item in listC07Product)
                                                                    {
                                                                        if (!string.IsNullOrEmpty(item.Code))
                                                                        {
                                                                            var totalQuantity = listProductPersonal.Where(s => s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID
                                                                                && s.ProductID.HasValue && s.ProductID == item.ID).Sum(s => s.Quantity.GetDouble());

                                                                            UpdateElement(listElement, PayrollElement.CountProduct.ToString() + "_" + item.Code, totalQuantity);
                                                                        }
                                                                    }
                                                                }

                                                                #endregion

                                                                #endregion

                                                                #region Các phần tử lấy từ module bảo hiểm

                                                                var insuranceMonthly = listInsuranceMonthly.Where(s => s.EmployeeID == workHistory.EmployeeID).FirstOrDefault();
                                                                if (insuranceMonthly != null)
                                                                {
                                                                    if (formula.Formula.Contains(PayrollElement.EmpSocialInsAmount.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.EmpSocialInsAmount.ToString(),
                                                                            insuranceMonthly.EmpSocialInsAmount.GetString().Decrypt().TryGetValue<double>());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.EmpHealthInsAmount.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.EmpHealthInsAmount.ToString(),
                                                                            insuranceMonthly.EmpHealthInsAmount.GetString().Decrypt().TryGetValue<double>());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.EmpUnemployAmount.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.EmpUnemployAmount.ToString(),
                                                                            insuranceMonthly.EmpUnemployAmount.GetString().Decrypt().TryGetValue<double>());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.ComSocialInsAmount.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.ComSocialInsAmount.ToString(),
                                                                            insuranceMonthly.ComSocialInsAmount.GetString().Decrypt().TryGetValue<double>());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.ComHealthInsAmount.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.ComHealthInsAmount.ToString(),
                                                                            insuranceMonthly.ComHealthInsAmount.GetString().Decrypt().TryGetValue<double>());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.ComUnemployAmount.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.ComUnemployAmount.ToString(),
                                                                            insuranceMonthly.ComUnemployAmount.GetString().Decrypt().TryGetValue<double>());
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.MinSalaryRegion1.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.MinSalaryRegion1.ToString(), c08MinSalary.Region1.GetDouble());
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.MinSalaryRegion2.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.MinSalaryRegion2.ToString(), c08MinSalary.Region2.GetDouble());
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.MinSalaryRegion3.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.MinSalaryRegion3.ToString(), c08MinSalary.Region3.GetDouble());
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.MinSalaryRegion4.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.MinSalaryRegion4.ToString(), c08MinSalary.Region4.GetDouble());
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.MaxInsSocial.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.MaxInsSocial.ToString(), c08InsConfigRate.MaxInsSocial.GetDouble());
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.MaxInsHealth.ToString()))
                                                                {
                                                                    UpdateElement(listElement, PayrollElement.MaxInsHealth.ToString(), c08InsConfigRate.MaxInsHealth.GetDouble());
                                                                }

                                                                #endregion

                                                                #region Các phần tử lấy từ module đào tạo

                                                                if (formula.Formula.Contains(PayrollElement.TrainingHours.ToString()))
                                                                {
                                                                    var totalHours = listD10Attendance.Where(s => s.EmployeeID == workHistory.EmployeeID)
                                                                        .Sum(s => s.TotalHours.GetDouble());

                                                                    UpdateElement(listElement, PayrollElement.TrainingHours.ToString(), totalHours);
                                                                }

                                                                #endregion

                                                                #region Các phần tử lấy từ module đào tạo đánh giá

                                                                if (formula.Formula.Contains(PayrollElement.FinalResult.GetString()))
                                                                {
                                                                    var empKPI = listEmpKPI.Where(s => s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID).FirstOrDefault();
                                                                    if (empKPI != null)
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.FinalResult.GetString(), empKPI.FinalResult.GetDouble());
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.KPIMonthFinalResult.GetString()))
                                                                {
                                                                    var empKPIs = listEmpKPIs.Where(s => s.EmployeeID.HasValue && s.EmployeeID == workHistory.EmployeeID).FirstOrDefault();
                                                                    if (empKPIs != null)
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.KPIMonthFinalResult.GetString(), empKPIs.FinalResult.GetDouble());
                                                                    }
                                                                }

                                                                if (formula.Formula.Contains(PayrollElement.DeptKPIsMonthFinalResult.GetString()))
                                                                {
                                                                    if (workHistory.OrgStructureID.HasValue)
                                                                    {
                                                                        var finalResult = listDeptKPIsMonth.Where(s => s.OrgStructureID.HasValue && s.OrgStructureID == workHistory.OrgStructureID)
                                                                            .Sum(s => s.FinalResult.GetDouble());

                                                                        UpdateElement(listElement, PayrollElement.DeptKPIsMonthFinalResult.GetString(), finalResult);
                                                                    }
                                                                }

                                                                #endregion

                                                                #region Các phần tử lấy từ module công

                                                                Parallel.ForEach(listAttendanceByEmployee, parallelOptions, (attendance) =>
                                                                {
                                                                    int countOTNormalNight = 0;
                                                                    int countOTWeekendNight = 0;
                                                                    int countOTWeekendNightGreater = 0;
                                                                    int countHolidayNight = 0;
                                                                    double hourGreater = 0;
                                                                    double totalOvertimeType1 = 0;
                                                                    double totalOvertimeType2 = 0;
                                                                    double totalOvertimeType3 = 0;
                                                                    double totalOvertimeType4 = 0;
                                                                    var listLeaveTypeID = new List<Guid?>();
                                                                    int countShift = 0;

                                                                    #region Các phần tử từ bảng công D06_Attendance

                                                                    Dictionary<Guid, int> listBasicSalaryIndex = new Dictionary<Guid, int>();

                                                                    if (formula.Formula.Contains(PayrollElement.StdWorkDay.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.StdWorkDay.ToString(), attendance.StdWorkDay.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.SickDayRemain.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.SickDayRemain.ToString(), attendance.SickDayRemain.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.SickDayTaken.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.SickDayTaken.ToString(), attendance.SickDayTaken.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.AnlDayAddin.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.AnlDayAddin.ToString(), attendance.AnlDayAddin.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.AnlDayAvailable.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.AnlDayAvailable.ToString(), attendance.AnlDayAvailable.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.AnlDayRemain.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.AnlDayRemain.ToString(), attendance.AnlDayRemain.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.AnlDayUsing.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.AnlDayUsing.ToString(), attendance.AnlDayUsing.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.LateEarlyCount.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.LateEarlyCount.ToString(), attendance.LateEarlyCount.GetInteger());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.LateHours.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.LateHours.ToString(), attendance.LateHours.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.EarlyHours.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.EarlyHours.ToString(), attendance.EarlyHours.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.RealWorkDay.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.RealWorkDay.ToString(), attendance.RealWorkDay.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.PaidWorkDay.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.PaidWorkDay.ToString(), attendance.PaidWorkDay.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.UnPaidLeaveHours.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.UnPaidLeaveHours.ToString(), attendance.UnPaidLeaveHours.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.NightShiftHours.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.NightShiftHours.ToString(), attendance.NightShiftHours.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.PaidLeaveHours.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.PaidLeaveHours.ToString(), attendance.PaidLeaveHours.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.WeekendHours.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.WeekendHours.ToString(), attendance.WeekendHours.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.WeekendNightHours.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.WeekendNightHours.ToString(), attendance.WeekendNightHours.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.HolidayHours.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.HolidayHours.ToString(), attendance.HolidayHours.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.HolidayNightHours.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.HolidayNightHours.ToString(), attendance.HolidayNightHours.GetDouble());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.CountHLDInMonth.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.CountHLDInMonth.ToString(), countHoliday);
                                                                    }

                                                                    #region Lấy số giờ nghỉ trong tháng theo mã loại ngày nghỉ 

                                                                    foreach (var leaveType in listLeaveType)
                                                                    {
                                                                        if (formula.Formula.Contains((PayrollElement.LeaveHours.ToString() + "_" + leaveType.Code)))
                                                                        {
                                                                            if (attendance.LeaveTypeID1.HasValue && attendance.LeaveTypeID1 == leaveType.ID)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours1.GetDouble());
                                                                            }

                                                                            if (attendance.LeaveTypeID2.HasValue && attendance.LeaveTypeID2 == leaveType.ID)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours2.GetDouble());
                                                                            }

                                                                            if (attendance.LeaveTypeID3.HasValue && attendance.LeaveTypeID3 == leaveType.ID)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours3.GetDouble());
                                                                            }

                                                                            if (attendance.LeaveTypeID4.HasValue && attendance.LeaveTypeID4 == leaveType.ID)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours4.GetDouble());
                                                                            }

                                                                            if (attendance.LeaveTypeID5.HasValue && attendance.LeaveTypeID5 == leaveType.ID)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours5.GetDouble());
                                                                            }

                                                                            if (attendance.LeaveTypeID6.HasValue && attendance.LeaveTypeID6 == leaveType.ID)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours6.GetDouble());
                                                                            }
                                                                        }
                                                                    }

                                                                    #endregion

                                                                    #region  Lấy số giờ tăng ca trong tháng theo từng loại tăng ca

                                                                    foreach (var overtimeType in listOvertimeType)
                                                                    {
                                                                        if (formula.Formula.Contains((PayrollElement.OvertimeHours.ToString() + "_" + overtimeType.Code)))
                                                                        {
                                                                            if (attendance.OvertimeTypeID1.HasValue && attendance.OvertimeTypeID1 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours1);
                                                                            }

                                                                            if (attendance.OvertimeTypeID2.HasValue && attendance.OvertimeTypeID2 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours2);
                                                                            }

                                                                            if (attendance.OvertimeTypeID3.HasValue && attendance.OvertimeTypeID3 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours3);
                                                                            }

                                                                            if (attendance.OvertimeTypeID4.HasValue && attendance.OvertimeTypeID4 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours4);
                                                                            }

                                                                            if (attendance.OvertimeTypeID5.HasValue && attendance.OvertimeTypeID5 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours5);
                                                                            }

                                                                            if (attendance.OvertimeTypeID6.HasValue && attendance.OvertimeTypeID6 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours6);
                                                                            }

                                                                            if (attendance.OvertimeTypeID7.HasValue && attendance.OvertimeTypeID7 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours7);
                                                                            }

                                                                            if (attendance.OvertimeTypeID8.HasValue && attendance.OvertimeTypeID8 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours8);
                                                                            }
                                                                        }
                                                                    }

                                                                    #endregion

                                                                    #endregion

                                                                    var listAttendanceItemByEmployee = listAttendanceItem.Where(d =>
                                                                        d.AttendanceID == attendance.ID).OrderBy(d => d.AttendanceDate).ToArray();

                                                                    if (formula.Formula.Contains(PayrollElement.WorkPaidNormalShiftGreater.ToString()))
                                                                    {
                                                                        var hourWorkPaid = formula.Formula.Substring(formula.Formula.IndexOf("_") + 1).Replace("_", ".").TryGetValue<double>();

                                                                        var countWorkPaidNormalShift = listAttendanceItemByEmployee.Where(s => s.WorkPaidHours.HasValue
                                                                            && s.WorkPaidHours >= hourWorkPaid && s.IsNightShift != true).Count();

                                                                        UpdateElement(listElement, formula.Formula, countWorkPaidNormalShift);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.WorkPaidNightShiftGreater.ToString()))
                                                                    {
                                                                        var hourWorkPaid = formula.Formula.Substring(formula.Formula.IndexOf("_") + 1).Replace("_", ".").TryGetValue<double>();

                                                                        var countWorkPaidNightShift = listAttendanceItemByEmployee.Where(s =>
                                                                            (s.WorkPaidHours.GetDouble() + s.WeekendHours.GetDouble() + s.WeekendNightHours.GetDouble()
                                                                            + s.HolidayHours.GetDouble() + s.HolidayNightHours.GetDouble()) >= hourWorkPaid
                                                                            && s.IsNightShift.GetBoolean() == true).Count();

                                                                        UpdateElement(listElement, formula.Formula, countWorkPaidNightShift);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.WorkPaidSunGreater.ToString()))
                                                                    {
                                                                        var hourWorkPaid = formula.Formula.Substring(formula.Formula.IndexOf("_") + 1).Replace("_", ".").TryGetValue<double>();

                                                                        var countWorkPaidHoursSun = listAttendanceItemByEmployee.Where(s => s.AttendanceDate.HasValue && s.IsNightShift.GetBoolean() != true
                                                                            && s.AttendanceDate.Value.DayOfWeek == DayOfWeek.Sunday && s.WorkPaidHours.GetDouble() >= hourWorkPaid).Count();

                                                                        UpdateElement(listElement, formula.Formula, countWorkPaidHoursSun);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.OTNormalNightGreater.ToString())
                                                                    || formula.Formula.Contains(PayrollElement.OTWeekendNightGreater.ToString())
                                                                    || formula.Formula.Contains(PayrollElement.OTHolidayNightGreater.ToString())
                                                                    || formula.Formula.Contains(PayrollElement.OTWeekendNightSunGreater.ToString()))
                                                                    {
                                                                        hourGreater = formula.Formula.Substring(formula.Formula.IndexOf("_") + 1).Replace("_", ".").TryGetValue<double>();
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.PregnancyHours.ToString()))
                                                                    {
                                                                        var pregnancyHours = listAttendanceItemByEmployee.Sum(s => s.PregnancyHours.GetDouble());

                                                                        UpdateElement(listElement, PayrollElement.PregnancyHours.ToString(), pregnancyHours);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.WorkingProbationHours.ToString()))
                                                                    {
                                                                        if (workHistory.DateEndProbation.HasValue && workHistory.DateEndProbation >= fromDate)
                                                                        {
                                                                            var attendanceDateFrom = fromDate;
                                                                            var attendanceDateTo = toDate;

                                                                            if (workHistory.DateEmployment.HasValue && workHistory.DateEmployment > fromDate)
                                                                            {
                                                                                attendanceDateFrom = workHistory.DateEmployment.Value;
                                                                            }

                                                                            if (workHistory.DateEndProbation < toDate)
                                                                            {
                                                                                attendanceDateTo = workHistory.DateEndProbation.Value;
                                                                            }

                                                                            var sumWorkPaidHours = listAttendanceItemByEmployee.Where(s => s.AttendanceDate.HasValue
                                                                                && s.AttendanceDate >= attendanceDateFrom && s.AttendanceDate <= attendanceDateTo)
                                                                                .Sum(s => s.WorkPaidHours.GetDouble());

                                                                            UpdateElement(listElement, PayrollElement.WorkingProbationHours.ToString(), sumWorkPaidHours);
                                                                        }
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.CountShiftType.ToString()))
                                                                    {
                                                                        var hourWorkPaid = formula.Formula.Split('_').ToArray();
                                                                        if (hourWorkPaid != null && hourWorkPaid.Count() > 0 && hourWorkPaid.Count() >= 3)
                                                                        {
                                                                            var countWorkPaidHours = listAttendanceItemByEmployee.Where(s => !string.IsNullOrEmpty(s.ShiftCode) && s.ShiftCode == hourWorkPaid[1]
                                                                                && s.WorkPaidHours.GetDouble() >= hourWorkPaid[2].TryGetValue<double>()).Count();

                                                                            UpdateElement(listElement, formula.Formula, countWorkPaidHours);
                                                                        }
                                                                    }

                                                                    Parallel.ForEach(listAttendanceItemByEmployee, parallelOptions, (attendanceItem) =>
                                                                    {
                                                                        #region Tạo phần tử theo bảng công chi tiết

                                                                        //Add thêm lương đang có hiệu lực cho ngày đầu tháng
                                                                        var basicSalaryByEmployee = listBasicSalary.Where(d => d.DateEffective <= attendanceItem.AttendanceDate
                                                                            && d.EmployeeID == workHistory.EmployeeID).OrderByDescending(d => d.DateEffective).FirstOrDefault();
                                                                        if (basicSalaryByEmployee != null)
                                                                        {
                                                                            int basicSalaryIndex = 1;

                                                                            lock (lockObject)
                                                                            {
                                                                                if (listBasicSalaryIndex.ContainsKey(basicSalaryByEmployee.ID))
                                                                                {
                                                                                    basicSalaryIndex = listBasicSalaryIndex[basicSalaryByEmployee.ID];
                                                                                }
                                                                                else
                                                                                {
                                                                                    basicSalaryIndex = listBasicSalaryIndex.Count + 1;//tăng lên 1 index
                                                                                    listBasicSalaryIndex.Add(basicSalaryByEmployee.ID, basicSalaryIndex);
                                                                                }
                                                                            }

                                                                            var elementNameIndex = PayrollElement.BasicSalary.ToString() + "_" + basicSalaryIndex;

                                                                            if (formula.Formula.Contains(elementNameIndex))
                                                                            {
                                                                                var basicSalary = basicSalaryByEmployee.BasicSalary.Decrypt().TryGetValue<double>();
                                                                                UpdateElement(listElement, elementNameIndex, basicSalary, false);
                                                                            }

                                                                            elementNameIndex = PayrollElement.LateEarlyCount.ToString() + "_" + basicSalaryIndex;
                                                                            if (formula.Formula.Contains(elementNameIndex))
                                                                            {
                                                                                UpdateElement(listElement, elementNameIndex, attendanceItem.LateEarlyCount.GetInteger(), true);
                                                                            }

                                                                            elementNameIndex = PayrollElement.LateMinRound.ToString() + "_" + basicSalaryIndex;
                                                                            if (formula.Formula.Contains(elementNameIndex))
                                                                            {
                                                                                UpdateElement(listElement, elementNameIndex, attendanceItem.LateMinRound.GetDouble(), true);
                                                                            }

                                                                            elementNameIndex = PayrollElement.EarlyMinRound.ToString() + "_" + basicSalaryIndex;
                                                                            if (formula.Formula.Contains(elementNameIndex))
                                                                            {
                                                                                UpdateElement(listElement, elementNameIndex, attendanceItem.EarlyMinRound.GetDouble(), true);
                                                                            }

                                                                            elementNameIndex = PayrollElement.WorkHours.ToString() + "_" + basicSalaryIndex;
                                                                            if (formula.Formula.Contains(elementNameIndex))
                                                                            {
                                                                                UpdateElement(listElement, elementNameIndex, attendanceItem.WorkHours.GetDouble(), true);
                                                                            }

                                                                            elementNameIndex = PayrollElement.WorkPaidHours.ToString() + "_" + basicSalaryIndex;
                                                                            if (formula.Formula.Contains(elementNameIndex))
                                                                            {
                                                                                UpdateElement(listElement, elementNameIndex, attendanceItem.WorkPaidHours.GetDouble(), true);
                                                                            }

                                                                            elementNameIndex = PayrollElement.PaidLeaveHours.ToString() + "_" + basicSalaryIndex;
                                                                            if (formula.Formula.Contains(elementNameIndex))
                                                                            {
                                                                                UpdateElement(listElement, elementNameIndex, attendanceItem.PaidLeaveHours.GetDouble(), true);
                                                                            }

                                                                            elementNameIndex = PayrollElement.UnPaidLeaveHours.ToString() + "_" + basicSalaryIndex;
                                                                            if (formula.Formula.Contains(elementNameIndex))
                                                                            {
                                                                                UpdateElement(listElement, elementNameIndex, attendanceItem.UnPaidLeaveHours.GetDouble(), true);
                                                                            }

                                                                            elementNameIndex = D06_AttendanceItem.FieldNames.NightShiftHours + "_" + basicSalaryIndex;
                                                                            if (formula.Formula.Contains(elementNameIndex))
                                                                            {
                                                                                UpdateElement(listElement, elementNameIndex, attendanceItem.NightShiftHours.GetDouble(), true);
                                                                            }


                                                                            if (attendanceItem.LeaveTypeID1.HasValue && attendanceItem.LeaveHours1.GetDouble() > 0)
                                                                            {
                                                                                var leaveType = listLeaveType.Where(d => d.ID == attendanceItem.LeaveTypeID1).FirstOrDefault();
                                                                                elementNameIndex = AppConstants.Leave + "_" + leaveType?.Code.GetString() + "_" + basicSalaryIndex;
                                                                                if (formula.Formula.Contains(elementNameIndex))
                                                                                {
                                                                                    UpdateElement(listElement, elementNameIndex, attendanceItem.LeaveHours1.GetDouble(), true);
                                                                                }
                                                                            }

                                                                            if (attendanceItem.LeaveTypeID2.HasValue && attendanceItem.LeaveHours2.GetDouble() > 0)
                                                                            {
                                                                                var leaveType = listLeaveType.Where(d => d.ID == attendanceItem.LeaveTypeID2).FirstOrDefault();
                                                                                elementNameIndex = AppConstants.Leave + "_" + leaveType?.Code.GetString() + "_" + basicSalaryIndex;
                                                                                if (formula.Formula.Contains(elementNameIndex))
                                                                                {
                                                                                    UpdateElement(listElement, elementNameIndex, attendanceItem.LeaveHours2.GetDouble(), true);
                                                                                }
                                                                            }

                                                                            if (attendanceItem.LeaveTypeID3.HasValue && attendanceItem.LeaveHours3.GetDouble() > 0)
                                                                            {
                                                                                var leaveType = listLeaveType.Where(d => d.ID == attendanceItem.LeaveTypeID3).FirstOrDefault();
                                                                                elementNameIndex = AppConstants.Leave + "_" + leaveType?.Code.GetString() + "_" + basicSalaryIndex;
                                                                                if (formula.Formula.Contains(elementNameIndex))
                                                                                {
                                                                                    UpdateElement(listElement, elementNameIndex, attendanceItem.LeaveHours3.GetDouble(), true);
                                                                                }
                                                                            }

                                                                            if (attendanceItem.OvertimeTypeID1.HasValue && attendanceItem.OvertimeHours1.GetDouble() > 0)
                                                                            {
                                                                                var overtimeType = listOvertimeType.Where(d => d.ID == attendanceItem.OvertimeTypeID1).FirstOrDefault();
                                                                                elementNameIndex = AppConstants.Overtime + "_" + overtimeType?.Code.GetString() + "_" + basicSalaryIndex;
                                                                                if (formula.Formula.Contains(elementNameIndex))
                                                                                {
                                                                                    UpdateElement(listElement, elementNameIndex, attendanceItem.OvertimeHours1.GetDouble(), true);
                                                                                }
                                                                            }

                                                                            if (attendanceItem.OvertimeTypeID2.HasValue && attendanceItem.OvertimeHours2.GetDouble() > 0)
                                                                            {
                                                                                var overtimeType = listOvertimeType.Where(d => d.ID == attendanceItem.OvertimeTypeID2).FirstOrDefault();
                                                                                elementNameIndex = AppConstants.Overtime + "_" + overtimeType?.Code.GetString() + "_" + basicSalaryIndex;
                                                                                if (formula.Formula.Contains(elementNameIndex))
                                                                                {
                                                                                    UpdateElement(listElement, elementNameIndex, attendanceItem.OvertimeHours2.GetDouble(), true);
                                                                                }
                                                                            }

                                                                            if (attendanceItem.OvertimeTypeID3.HasValue && attendanceItem.OvertimeHours3.GetDouble() > 0)
                                                                            {
                                                                                var overtimeType = listOvertimeType.Where(d => d.ID == attendanceItem.OvertimeTypeID3).FirstOrDefault();
                                                                                elementNameIndex = AppConstants.Overtime + "_" + overtimeType?.Code.GetString() + "_" + basicSalaryIndex;
                                                                                if (formula.Formula.Contains(elementNameIndex))
                                                                                {
                                                                                    UpdateElement(listElement, elementNameIndex, attendanceItem.OvertimeHours3.GetDouble(), true);
                                                                                }
                                                                            }

                                                                            if (attendanceItem.OvertimeTypeID4.HasValue && attendanceItem.OvertimeHours4.GetDouble() > 0)
                                                                            {
                                                                                var overtimeType = listOvertimeType.Where(d => d.ID == attendanceItem.OvertimeTypeID4).FirstOrDefault();
                                                                                elementNameIndex = AppConstants.Overtime + "_" + overtimeType?.Code.GetString() + "_" + basicSalaryIndex;
                                                                                if (formula.Formula.Contains(elementNameIndex))
                                                                                {
                                                                                    UpdateElement(listElement, elementNameIndex, attendanceItem.OvertimeHours4.GetDouble(), true);
                                                                                }
                                                                            }
                                                                        }

                                                                        #endregion

                                                                        #region Đếm số lần nghỉ trong tháng theo mã loại ngày nghỉ 

                                                                        if (attendanceItem.LeaveTypeID1.HasValue)
                                                                        {
                                                                            lock (lockObject)
                                                                            {
                                                                                listLeaveTypeID.Add(attendanceItem.LeaveTypeID1);
                                                                            }
                                                                        }

                                                                        if (attendanceItem.LeaveTypeID2.HasValue)
                                                                        {
                                                                            lock (lockObject)
                                                                            {
                                                                                listLeaveTypeID.Add(attendanceItem.LeaveTypeID2);
                                                                            }
                                                                        }

                                                                        if (attendanceItem.LeaveTypeID3.HasValue)
                                                                        {
                                                                            lock (lockObject)
                                                                            {
                                                                                listLeaveTypeID.Add(attendanceItem.LeaveTypeID3);
                                                                            }
                                                                        }

                                                                        #endregion

                                                                        #region Tổng OT theo từng loại tăng ca

                                                                        double totalOTNormalNight = 0;
                                                                        double totalOTWeekendNight = 0;
                                                                        double totalOTWeekendNightGreater = 0;
                                                                        double totalHolidayNight = 0;

                                                                        if (attendanceItem.OvertimeTypeID1.HasValue)
                                                                        {
                                                                            var overtimeType = listOvertimeType.Where(s => s.ID == attendanceItem.OvertimeTypeID1
                                                                                && !string.IsNullOrWhiteSpace(s.Code)).FirstOrDefault();
                                                                            if (overtimeType != null)
                                                                            {
                                                                                if (formula.Formula.Contains((PayrollElement.OvertimeHoursItem.ToString() + "_" + overtimeType.Code)))
                                                                                {
                                                                                    totalOvertimeType1 += attendanceItem.OvertimeHours1.GetDouble();

                                                                                    UpdateElement(listElement, PayrollElement.OvertimeHoursItem.ToString() + "_" + overtimeType.Code, totalOvertimeType1);
                                                                                }

                                                                                if (!string.IsNullOrEmpty(overtimeType.OvertimeType))
                                                                                {
                                                                                    if (overtimeType.OvertimeType == OvertimeType.OTNormal.ToString()
                                                                                        || overtimeType.OvertimeType == OvertimeType.OTNormalNight.ToString())
                                                                                    {
                                                                                        totalOTNormalNight += attendanceItem.OvertimeHours1.GetDouble();
                                                                                    }

                                                                                    if (overtimeType.OvertimeType == OvertimeType.OTWeekend.ToString()
                                                                                        || overtimeType.OvertimeType == OvertimeType.OTWeekendNight.ToString())
                                                                                    {
                                                                                        totalOTWeekendNight += attendanceItem.OvertimeHours1.GetDouble();

                                                                                        if (attendanceItem.AttendanceDate.HasValue && attendanceItem.AttendanceDate.Value.DayOfWeek == DayOfWeek.Sunday)
                                                                                        {
                                                                                            totalOTWeekendNightGreater += attendanceItem.OvertimeHours1.GetDouble();
                                                                                        }
                                                                                    }

                                                                                    if (overtimeType.OvertimeType == OvertimeType.OTHoliday.ToString()
                                                                                        || overtimeType.OvertimeType == OvertimeType.OTHolidayNight.ToString())
                                                                                    {
                                                                                        totalHolidayNight += attendanceItem.OvertimeHours1.GetDouble();
                                                                                    }
                                                                                }
                                                                            }
                                                                        }

                                                                        if (attendanceItem.OvertimeTypeID2.HasValue)
                                                                        {
                                                                            var overtimeType = listOvertimeType.Where(s => s.ID == attendanceItem.OvertimeTypeID2
                                                                                && !string.IsNullOrWhiteSpace(s.Code)).FirstOrDefault();
                                                                            if (overtimeType != null && formula.Formula.Contains((PayrollElement.OvertimeHoursItem.ToString() + "_" + overtimeType.Code)))
                                                                            {
                                                                                totalOvertimeType2 += attendanceItem.OvertimeHours2.GetDouble();

                                                                                UpdateElement(listElement, PayrollElement.OvertimeHoursItem.ToString() + "_" + overtimeType.Code, totalOvertimeType2);
                                                                            }

                                                                            if (!string.IsNullOrEmpty(overtimeType.OvertimeType))
                                                                            {
                                                                                if (overtimeType.OvertimeType == OvertimeType.OTNormal.ToString()
                                                                                    || overtimeType.OvertimeType == OvertimeType.OTNormalNight.ToString())
                                                                                {
                                                                                    totalOTNormalNight += attendanceItem.OvertimeHours2.GetDouble();
                                                                                }

                                                                                if (overtimeType.OvertimeType == OvertimeType.OTWeekend.ToString()
                                                                                    || overtimeType.OvertimeType == OvertimeType.OTWeekendNight.ToString())
                                                                                {
                                                                                    totalOTWeekendNight += attendanceItem.OvertimeHours2.GetDouble();

                                                                                    if (attendanceItem.AttendanceDate.HasValue && attendanceItem.AttendanceDate.Value.DayOfWeek == DayOfWeek.Sunday)
                                                                                    {
                                                                                        totalOTWeekendNightGreater += attendanceItem.OvertimeHours2.GetDouble();
                                                                                    }
                                                                                }

                                                                                if (overtimeType.OvertimeType == OvertimeType.OTHoliday.ToString()
                                                                                    || overtimeType.OvertimeType == OvertimeType.OTHolidayNight.ToString())
                                                                                {
                                                                                    totalHolidayNight += attendanceItem.OvertimeHours2.GetDouble();
                                                                                }
                                                                            }
                                                                        }

                                                                        if (attendanceItem.OvertimeTypeID3.HasValue)
                                                                        {
                                                                            var overtimeType = listOvertimeType.Where(s => s.ID == attendanceItem.OvertimeTypeID3
                                                                                && !string.IsNullOrWhiteSpace(s.Code)).FirstOrDefault();
                                                                            if (overtimeType != null && formula.Formula.Contains((PayrollElement.OvertimeHoursItem.ToString() + "_" + overtimeType.Code)))
                                                                            {
                                                                                totalOvertimeType3 += attendanceItem.OvertimeHours3.GetDouble();

                                                                                UpdateElement(listElement, PayrollElement.OvertimeHoursItem.ToString() + "_" + overtimeType.Code, totalOvertimeType3);
                                                                            }

                                                                            if (!string.IsNullOrEmpty(overtimeType.OvertimeType))
                                                                            {
                                                                                if (overtimeType.OvertimeType == OvertimeType.OTNormal.ToString()
                                                                                    || overtimeType.OvertimeType == OvertimeType.OTNormalNight.ToString())
                                                                                {
                                                                                    totalOTNormalNight += attendanceItem.OvertimeHours3.GetDouble();
                                                                                }

                                                                                if (overtimeType.OvertimeType == OvertimeType.OTWeekend.ToString()
                                                                                    || overtimeType.OvertimeType == OvertimeType.OTWeekendNight.ToString())
                                                                                {
                                                                                    totalOTWeekendNight += attendanceItem.OvertimeHours3.GetDouble();

                                                                                    if (attendanceItem.AttendanceDate.HasValue && attendanceItem.AttendanceDate.Value.DayOfWeek == DayOfWeek.Sunday)
                                                                                    {
                                                                                        totalOTWeekendNightGreater += attendanceItem.OvertimeHours3.GetDouble();
                                                                                    }
                                                                                }

                                                                                if (overtimeType.OvertimeType == OvertimeType.OTHoliday.ToString()
                                                                                    || overtimeType.OvertimeType == OvertimeType.OTHolidayNight.ToString())
                                                                                {
                                                                                    totalHolidayNight += attendanceItem.OvertimeHours3.GetDouble();
                                                                                }
                                                                            }
                                                                        }

                                                                        if (attendanceItem.OvertimeTypeID4.HasValue)
                                                                        {
                                                                            var overtimeType = listOvertimeType.Where(s => s.ID == attendanceItem.OvertimeTypeID4
                                                                                && !string.IsNullOrWhiteSpace(s.Code)).FirstOrDefault();
                                                                            if (overtimeType != null && formula.Formula.Contains((PayrollElement.OvertimeHoursItem.ToString() + "_" + overtimeType.Code)))
                                                                            {
                                                                                totalOvertimeType4 += attendanceItem.OvertimeHours4.GetDouble();

                                                                                UpdateElement(listElement, PayrollElement.OvertimeHoursItem.ToString() + "_" + overtimeType.Code, totalOvertimeType4);
                                                                            }

                                                                            if (!string.IsNullOrEmpty(overtimeType.OvertimeType))
                                                                            {
                                                                                if (overtimeType.OvertimeType == OvertimeType.OTNormal.ToString()
                                                                                    || overtimeType.OvertimeType == OvertimeType.OTNormalNight.ToString())
                                                                                {
                                                                                    totalOTNormalNight += attendanceItem.OvertimeHours4.GetDouble();
                                                                                }

                                                                                if (overtimeType.OvertimeType == OvertimeType.OTWeekend.ToString()
                                                                                    || overtimeType.OvertimeType == OvertimeType.OTWeekendNight.ToString())
                                                                                {
                                                                                    totalOTWeekendNight += attendanceItem.OvertimeHours4.GetDouble();

                                                                                    if (attendanceItem.AttendanceDate.HasValue && attendanceItem.AttendanceDate.Value.DayOfWeek == DayOfWeek.Sunday)
                                                                                    {
                                                                                        totalOTWeekendNightGreater += attendanceItem.OvertimeHours4.GetDouble();
                                                                                    }
                                                                                }

                                                                                if (overtimeType.OvertimeType == OvertimeType.OTHoliday.ToString()
                                                                                    || overtimeType.OvertimeType == OvertimeType.OTHolidayNight.ToString())
                                                                                {
                                                                                    totalHolidayNight += attendanceItem.OvertimeHours4.GetDouble();
                                                                                }
                                                                            }
                                                                        }

                                                                        if (totalOTNormalNight >= hourGreater)
                                                                        {
                                                                            countOTNormalNight++;
                                                                        }

                                                                        if (totalOTWeekendNight >= hourGreater)
                                                                        {
                                                                            countOTWeekendNight++;
                                                                        }

                                                                        if (totalOTWeekendNightGreater >= hourGreater)
                                                                        {
                                                                            countOTWeekendNightGreater++;
                                                                        }

                                                                        if (totalHolidayNight >= hourGreater)
                                                                        {
                                                                            countHolidayNight++;
                                                                        }

                                                                        #endregion

                                                                        if (attendanceItem.ShiftID.HasValue)
                                                                        {
                                                                            countShift++;
                                                                        }
                                                                    });

                                                                    var listPointDutyByEmp = listPointDuty.Where(s => s.EmployeeID == workHistory.EmployeeID).ToArray();

                                                                    if (formula.Formula.Contains(PayrollElement.AttCountPointDuty.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.AttCountPointDuty.ToString(), listPointDutyByEmp.Count());
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.AttPointDutyNormal.ToString()))
                                                                    {
                                                                        foreach (var leaveType in listLeaveType)
                                                                        {
                                                                            if (!string.IsNullOrEmpty(leaveType.Code))
                                                                            {
                                                                                var listAttendanceItemByEmpGroup = listAttendanceItemByEmployee.Where(s => s.ShiftID.HasValue
                                                                                    && (s.LeaveTypeID1 == leaveType.ID || s.LeaveTypeID2 == leaveType.ID || s.LeaveTypeID3 == leaveType.ID))
                                                                                    .GroupBy(s => s.ShiftID).ToArray();

                                                                                foreach (var attendanceItemByEmpGroups in listAttendanceItemByEmpGroup)
                                                                                {
                                                                                    var countAttPointDutyNormal = 0;
                                                                                    var shiftCode = listShift.Where(s => s.ID == attendanceItemByEmpGroups.Key).Select(s => s.Code).FirstOrDefault();
                                                                                    if (!string.IsNullOrEmpty(shiftCode))
                                                                                    {
                                                                                        foreach (var attendanceItemByEmpHoliday in attendanceItemByEmpGroups)
                                                                                        {
                                                                                            if (attendanceItemByEmpHoliday.AttendanceDate.HasValue)
                                                                                            {
                                                                                                countAttPointDutyNormal += listPointDutyByEmp.Where(s => s.DateFrom <= attendanceItemByEmpHoliday.AttendanceDate
                                                                                                    && s.DateTo >= attendanceItemByEmpHoliday.AttendanceDate).Count();
                                                                                            }
                                                                                        }

                                                                                        UpdateElement(listElement, PayrollElement.AttPointDutyNormal.ToString() + "_" + leaveType.Code + "_" + shiftCode, countAttPointDutyNormal);
                                                                                    }
                                                                                }
                                                                            }
                                                                        }
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.AttPointDutyWeekend.ToString()))
                                                                    {
                                                                        int countPointDutyByEmp = 0;

                                                                        var listAttendanceItemByEmpNotShift = listAttendanceItemByEmployee.Where(s => !s.ShiftID.HasValue).ToArray();

                                                                        foreach (var attendanceItem in listAttendanceItemByEmpNotShift)
                                                                        {
                                                                            if (attendanceItem.AttendanceDate.HasValue)
                                                                            {
                                                                                countPointDutyByEmp += listPointDutyByEmp.Where(s => s.DateFrom <= attendanceItem.AttendanceDate
                                                                                    && s.DateTo >= attendanceItem.AttendanceDate).Count();
                                                                            }
                                                                        }

                                                                        UpdateElement(listElement, PayrollElement.AttPointDutyWeekend.ToString(), countPointDutyByEmp);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.CountShift.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, PayrollElement.CountShift.ToString(), countShift);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.LeaveCount.ToString()))
                                                                    {
                                                                        var listGroupLeaveTypeID = listLeaveTypeID.GroupBy(s => s).ToArray();

                                                                        foreach (var leaveTypeID in listGroupLeaveTypeID)
                                                                        {
                                                                            var leaveType = listLeaveType.Where(s => s.ID == leaveTypeID.Key).FirstOrDefault();
                                                                            if (leaveType != null)
                                                                            {
                                                                                UpdateElement(listElement, PayrollElement.LeaveCount.ToString() + "_" + leaveType.Code, leaveTypeID.Count());
                                                                            }
                                                                        }
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.OTNormalNightGreater.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, formula.Formula, countOTNormalNight);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.OTWeekendNightGreater.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, formula.Formula, countOTWeekendNight);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.OTHolidayNightGreater.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, formula.Formula, countHolidayNight);
                                                                    }

                                                                    if (formula.Formula.Contains(PayrollElement.OTWeekendNightSunGreater.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, formula.Formula, countOTWeekendNightGreater);
                                                                    }

                                                                });

                                                                #endregion

                                                                #region Phần tử mã tiền tệ

                                                                if (formula.Formula.Contains(PayrollElement.ExchangeRate.ToString()))
                                                                {
                                                                    foreach (var exchangeRate in listExchangeRate)
                                                                    {
                                                                        if (!string.IsNullOrEmpty(exchangeRate.Code))
                                                                        {
                                                                            UpdateElement(listElement, PayrollElement.ExchangeRate.ToString() + "_" + exchangeRate.Code, exchangeRate.ExchangeRate.GetDecimal());
                                                                        }
                                                                    }
                                                                }

                                                                #endregion

                                                                lock (lockObject)
                                                                {
                                                                    //Nếu hơn số phần tử thiết kế thì thêm 1 dòng
                                                                    if (payrollElementIndex >= totalPayrollElement)
                                                                    {
                                                                        payrollElementIndex = 0;
                                                                        payrollDetail = null;
                                                                    }

                                                                    payrollElementIndex++;
                                                                }

                                                                if (payrollDetail == null)
                                                                {
                                                                    payrollDetail = new D07_PayrollDetail
                                                                    {
                                                                        PayrollID = payroll.ID
                                                                    };

                                                                    lock (lockObject)
                                                                    {
                                                                        helper.AddObject(payrollDetail);
                                                                    }
                                                                }

                                                                //Kiểm tra phần tử lỗi
                                                                messageError = formula.Code;

                                                                var formulaString = formula.Formula.GetString();
                                                                formulaString = formulaString.Replace("[", "");
                                                                formulaString = formulaString.Replace("]", "");

                                                                var result = calcEngine.Evaluate(formulaString);
                                                                calcEngine.AddVariable(formula.Code, result);
                                                                UpdateElement(listElement, formula.Code, result);

                                                                var elementName = AppConstants.Element + payrollElementIndex;
                                                                payrollDetail.SetPropertyValue(elementName, formula.Code);

                                                                elementName = AppConstants.Value + payrollElementIndex;

                                                                if (formula.FormulaType == FormulaType.Number.ToString())
                                                                {
                                                                    var valueNot0 = result.TryGetValue<double>();
                                                                    if (valueNot0 != 0)
                                                                    {
                                                                        payrollDetail.SetPropertyValue(elementName, result.GetString().Encrypt());
                                                                    }

                                                                    if (formula.IsSavePayroll.GetBoolean())
                                                                    {
                                                                        payrollIsSaveIndex++;

                                                                        var elementNameMaster = AppConstants.Element + payrollIsSaveIndex;
                                                                        payroll.SetPropertyValue(elementNameMaster, formula.Code);

                                                                        elementNameMaster = AppConstants.Value + payrollIsSaveIndex;

                                                                        payroll.SetPropertyValue(elementNameMaster, result.GetString().Encrypt());
                                                                    }
                                                                }
                                                                else
                                                                {
                                                                    if (!string.IsNullOrWhiteSpace(result.GetString()))
                                                                    {
                                                                        payrollDetail.SetPropertyValue(elementName, result.GetString());
                                                                    }

                                                                    if (formula.IsSavePayroll.GetBoolean())
                                                                    {
                                                                        payrollIsSaveIndex++;

                                                                        var elementNameMaster = AppConstants.Element + payrollIsSaveIndex;
                                                                        payroll.SetPropertyValue(elementNameMaster, formula.Code);

                                                                        elementNameMaster = AppConstants.Value + payrollIsSaveIndex;

                                                                        payroll.SetPropertyValue(elementNameMaster, result.GetString());
                                                                    }
                                                                }
                                                            }
                                                        }
                                                    }
                                                }
                                            });

                                            #endregion

                                            #region Lưu dữ liệu lương của từng page phân trang

                                            processedRowCount += listSelectedWorkHistoryID.Count();
                                            processInfo.TimeEnd = helper.CurrentDate();//last modified
                                            var percent = (decimal)processedRowCount / totalRowCount;
                                            processInfo.ProcessPercent = (int)(percent * 100);

                                            processInfo.ProcessResult = processedRowCount.ToString();
                                            processInfo.ProcessResult += "/" + totalRowCount.ToString();

                                            if (processInfo.ProcessPercent == 100)
                                            {
                                                processInfo.Status = ProcessStatus.Completed.ToString();
                                            }

                                            var submitStatus = helper.SaveChanges(userID, 2000);
                                            var lastSaveChanges = helper.LastSaveChanges;

                                            if (submitStatus != SubmitStatus.Succeed)
                                            {
                                                processInfo.ProcessPercent = 100;

                                                if (submitStatus == SubmitStatus.Locked)
                                                {
                                                    processInfo.Status = ProcessStatus.Locked.ToString();
                                                }
                                                else
                                                {
                                                    processInfo.Status = ProcessStatus.Error.ToString();
                                                }
                                            }

                                            var processStatus = processHelper.SaveChanges(userID);

                                            #endregion
                                        }
                                    }
                                    else
                                    {
                                        break;
                                    }
                                }
                                else
                                {
                                    break;
                                }
                            }
                        }
                        else
                        {
                            processInfo.ProcessPercent = 100;
                            processInfo.ProcessResult += "0/0";
                            processInfo.TimeEnd = processHelper.CurrentDate();
                            processInfo.Status = ProcessStatus.Completed.ToString();
                            var submitStatus = processHelper.SaveChanges(userID);
                        }
                    }
                    catch (Exception ex)
                    {
                        processInfo.ProcessPercent = 100;
                        processInfo.TimeEnd = processHelper.CurrentDate();
                        processInfo.Status = ProcessStatus.Error.ToString();
                        processInfo.ProcessError = ex.GetExceptionMessage() + ", " + messageError;
                        var submitStatus = processHelper.SaveChanges(userID);
                        throw;
                    }
                }
            }
        }

        private Dictionary<string, object> CreateDefaultElements(int salaryHistoryPerMonth,
            List<string> listLeaveTypeCode, List<string> listOvertimeTypeCode,
            List<string> listUnusualAllowanceCode, List<string> listDisciplineTypeCode,
            List<string> listPluralityType, List<string> listC07ProductGroupTypeCode,
            List<string> listC07ProductCode, List<string> listShiftCode,
            List<string> listExchangeRateCode, List<string> listC07UsualAllowanceCode)
        {
            var listElement = new Dictionary<string, object>();

            #region Phần tử từ hồ sơ nhân viên

            UpdateElement(listElement, PayrollElement.IsFirstMonth.ToString(), 0);
            UpdateElement(listElement, PayrollElement.SeniorityMonth.ToString(), 0);
            UpdateElement(listElement, PayrollElement.JobTitleCode.ToString(), string.Empty);
            UpdateElement(listElement, PayrollElement.Gender.ToString(), string.Empty);
            UpdateElement(listElement, PayrollElement.DateQuit.ToString(), null);
            UpdateElement(listElement, PayrollElement.IsTerminal.ToString(), 0);
            UpdateElement(listElement, PayrollElement.IsAfter15Terminal.ToString(), 0);
            UpdateElement(listElement, PayrollElement.IsNextWFromTerminal.ToString(), 0);
            UpdateElement(listElement, PayrollElement.DateEmployment.ToString(), null);
            UpdateElement(listElement, PayrollElement.DOB.ToString(), null);
            UpdateElement(listElement, PayrollElement.IsBirth.ToString(), null);
            UpdateElement(listElement, PayrollElement.IsProbation.ToString(), null);
            UpdateElement(listElement, PayrollElement.OrgStructureCode.ToString(), string.Empty);
            UpdateElement(listElement, PayrollElement.LocationCode.ToString(), string.Empty);
            UpdateElement(listElement, PayrollElement.PayrollGroupCode.ToString(), string.Empty);
            UpdateElement(listElement, PayrollElement.PayrollTableCode.ToString(), string.Empty);
            UpdateElement(listElement, PayrollElement.JobTitleCode.ToString(), string.Empty);
            UpdateElement(listElement, PayrollElement.PositionCode.ToString(), string.Empty);
            UpdateElement(listElement, PayrollElement.LaborFormCode.ToString(), string.Empty);
            UpdateElement(listElement, PayrollElement.ChildrenSupportCount.ToString(), 0);
            UpdateElement(listElement, PayrollElement.IsWalkedOff.ToString(), 0);
            UpdateElement(listElement, PayrollElement.EmpLevelBonusRate.GetString(), 0);
            UpdateElement(listElement, PayrollElement.EmpLevelCode.GetString(), string.Empty);
            UpdateElement(listElement, PayrollElement.LaborFormBonusRate.GetString(), 0);
            UpdateElement(listElement, PayrollElement.JobTitleBonusRate.GetString(), 0);
            UpdateElement(listElement, PayrollElement.SocicalInsNoJoin.GetString(), 0);

            foreach (var disciplineTypeCode in listDisciplineTypeCode)
            {
                UpdateElement(listElement, PayrollElement.DisciplineCount.ToString() + "_" + disciplineTypeCode, 0);
            }

            #endregion

            #region Phần tử từ module lương

            UpdateElement(listElement, PayrollElement.LastMonth.ToString(), 0);
            UpdateElement(listElement, PayrollElement.EfficiencyRateRequest.ToString(), 0);
            UpdateElement(listElement, PayrollElement.CountDay.ToString(), 0);
            UpdateElement(listElement, PayrollElement.CountSun.ToString(), 0);
            UpdateElement(listElement, PayrollElement.CountSat.ToString(), 0);
            UpdateElement(listElement, PayrollElement.BasicSalaryNew.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue1.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue2.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue3.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue4.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue5.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue6.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue7.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue8.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue9.ToString(), 0);
            UpdateElement(listElement, PayrollElement.BasicSalaryOld.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue1Old.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue2Old.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue3Old.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue4Old.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue5Old.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue6Old.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue7Old.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue8Old.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AllowanceValue9Old.ToString(), 0);
            UpdateElement(listElement, PayrollElement.GSDMain.ToString(), 0);
            UpdateElement(listElement, PayrollElement.GSDSupport.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalGSDLineManage.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalHoursLineManage.ToString(), 0);
            UpdateElement(listElement, PayrollElement.CountLineManage.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalGSDLineLeader.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalGSDSupervisor.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalGSDManager.ToString(), 0);
            UpdateElement(listElement, PayrollElement.ToTalGSDGroup.ToString(), 0);
            UpdateElement(listElement, PayrollElement.GSDGroupEmp.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalEmployeeManage.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalEmpFailEfficiencyManage.ToString(), 0);
            UpdateElement(listElement, PayrollElement.Efficiency.ToString(), 0);
            UpdateElement(listElement, PayrollElement.EfficiencyRequest.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalGSDInLine.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalHoursInLine.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalDisciplineInLine.ToString(), 0);
            UpdateElement(listElement, PayrollElement.CountQualityDiscipline.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalGSDFaultQuality.ToString(), 0);
            UpdateElement(listElement, PayrollElement.IsLineFaultQuality.ToString(), 0);
            UpdateElement(listElement, PayrollElement.UnAllowanceAllDescription.ToString(), string.Empty);
            UpdateElement(listElement, PayrollElement.TotalGSDWalkedOffGroupInLine.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalWalkedOffLineManage.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalEmployeeQuitManage.ToString(), 0);
            UpdateElement(listElement, PayrollElement.IsFaultQualityLineManage.ToString(), 0);
            UpdateElement(listElement, PayrollElement.CompetBudgetOrg.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalGSDOther.ToString(), 0);
            UpdateElement(listElement, PayrollElement.BonusAmountOrg.ToString(), 0);
            UpdateElement(listElement, PayrollElement.SalaryInsurance.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalWalkedOffOrgManage.ToString(), 0);
            UpdateElement(listElement, PayrollElement.PersonalRateNew.ToString(), 0);
            UpdateElement(listElement, PayrollElement.PersonalRateOld.ToString(), 0);
            UpdateElement(listElement, PayrollElement.InsuranceRate.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalGSDMainLineManage.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalEmployeeMainManage.ToString(), 0);
            UpdateElement(listElement, PayrollElement.TotalEmpFailEfficiencyMainManage.ToString(), 0);
            UpdateElement(listElement, PayrollElement.GSDEmpFaultQuality.ToString(), 0);

            foreach (var pluralityType in listPluralityType)
            {
                UpdateElement(listElement, PayrollElement.CountLineManage.ToString() + "_" + pluralityType, 0);
            }

            foreach (var unusualAllowanceCode in listUnusualAllowanceCode)
            {
                UpdateElement(listElement, PayrollElement.UnusualAllowance.ToString() + "_" + unusualAllowanceCode, 0);
            }

            foreach (var productGroupTypeCode in listC07ProductGroupTypeCode)
            {
                UpdateElement(listElement, PayrollElement.ProductGroupType.ToString() + "_" + productGroupTypeCode, 0);

                UpdateElement(listElement, PayrollElement.ProductGroup2Type.ToString() + "_" + productGroupTypeCode, 0);

                UpdateElement(listElement, PayrollElement.ProductGroupPublicType.ToString() + "_" + productGroupTypeCode, 0);

                UpdateElement(listElement, PayrollElement.TotalAmoutSalaryTransfer.ToString() + "_" + productGroupTypeCode, 0);
            }

            foreach (var productCode in listC07ProductCode)
            {
                UpdateElement(listElement, PayrollElement.CountProduct.ToString() + "_" + productCode, 0);
            }

            for (int basicSalaryIndex = 1; basicSalaryIndex <= salaryHistoryPerMonth; basicSalaryIndex++)
            {
                var elementName = PayrollElement.BasicSalary.ToString() + "_" + basicSalaryIndex;
                UpdateElement(listElement, elementName, 0);

                elementName = PayrollElement.LateEarlyCount.ToString() + "_" + basicSalaryIndex;
                UpdateElement(listElement, elementName, 0);

                elementName = PayrollElement.LateMinRound.ToString() + "_" + basicSalaryIndex;
                UpdateElement(listElement, elementName, 0);

                elementName = PayrollElement.EarlyMinRound.ToString() + "_" + basicSalaryIndex;
                UpdateElement(listElement, elementName, 0);

                elementName = PayrollElement.WorkHours.ToString() + "_" + basicSalaryIndex;
                UpdateElement(listElement, elementName, 0);

                elementName = PayrollElement.WorkPaidHours.ToString() + "_" + basicSalaryIndex;
                UpdateElement(listElement, elementName, 0);

                elementName = PayrollElement.PaidLeaveHours.ToString() + "_" + basicSalaryIndex;
                UpdateElement(listElement, elementName, 0);

                elementName = PayrollElement.UnPaidLeaveHours.ToString() + "_" + basicSalaryIndex;
                UpdateElement(listElement, elementName, 0);

                elementName = PayrollElement.NightShiftHours.ToString() + "_" + basicSalaryIndex;
                UpdateElement(listElement, elementName, 0);

                if (listLeaveTypeCode != null)
                {
                    foreach (var leaveTypeCode in listLeaveTypeCode)
                    {
                        elementName = AppConstants.Leave + "_" + leaveTypeCode + "_" + basicSalaryIndex;
                        UpdateElement(listElement, elementName, 0);
                    }
                }

                if (listOvertimeTypeCode != null)
                {
                    foreach (var overtimeTypeCode in listOvertimeTypeCode)
                    {
                        elementName = AppConstants.Overtime + "_" + overtimeTypeCode + "_" + basicSalaryIndex;
                        UpdateElement(listElement, elementName, 0);
                    }
                }

                foreach (var usualAllowanceCode in listC07UsualAllowanceCode)
                {
                    UpdateElement(listElement, PayrollElement.UsualAllowance.ToString() + "_" + usualAllowanceCode, 0);
                }
            }

            #endregion

            #region Phần tử từ module công

            UpdateElement(listElement, PayrollElement.CountHLDInMonth.ToString(), 0);

            foreach (var leaveType in listLeaveTypeCode)
            {
                UpdateElement(listElement, PayrollElement.LeaveCount.ToString() + "_" + leaveType, 0);
                UpdateElement(listElement, PayrollElement.LeaveHours.ToString() + "_" + leaveType, 0);
            }

            foreach (var overtimeType in listOvertimeTypeCode)
            {
                UpdateElement(listElement, PayrollElement.OvertimeHours.ToString() + "_" + overtimeType, 0);
                UpdateElement(listElement, PayrollElement.OvertimeHoursItem.ToString() + "_" + overtimeType, 0);
            }

            UpdateElement(listElement, PayrollElement.PregnancyHours.ToString(), 0);
            UpdateElement(listElement, PayrollElement.WorkingProbationHours.ToString(), 0);
            UpdateElement(listElement, PayrollElement.WorkPaidSunGreater.ToString(), 0);
            UpdateElement(listElement, PayrollElement.OTWeekendNightSunGreater.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AttPointDutyWeekend.ToString(), 0);
            UpdateElement(listElement, PayrollElement.AttCountPointDuty.ToString(), 0);

            foreach (var leaveTypeCode in listLeaveTypeCode)
            {
                foreach (var shiftCode in listShiftCode)
                {
                    UpdateElement(listElement, PayrollElement.AttPointDutyNormal.ToString() + "_" + leaveTypeCode + "_" + shiftCode, 0);
                }
            }

            #endregion

            #region Phần tử từ module bảo hiểm

            UpdateElement(listElement, PayrollElement.EmpSocialInsAmount.ToString(), 0);
            UpdateElement(listElement, PayrollElement.EmpHealthInsAmount.ToString(), 0);
            UpdateElement(listElement, PayrollElement.EmpUnemployAmount.ToString(), 0);
            UpdateElement(listElement, PayrollElement.ComSocialInsAmount.ToString(), 0);
            UpdateElement(listElement, PayrollElement.ComHealthInsAmount.ToString(), 0);
            UpdateElement(listElement, PayrollElement.ComUnemployAmount.ToString(), 0);
            UpdateElement(listElement, PayrollElement.MinSalaryRegion1.ToString(), 0);
            UpdateElement(listElement, PayrollElement.MinSalaryRegion2.ToString(), 0);
            UpdateElement(listElement, PayrollElement.MinSalaryRegion3.ToString(), 0);
            UpdateElement(listElement, PayrollElement.MinSalaryRegion4.ToString(), 0);
            UpdateElement(listElement, PayrollElement.MaxInsSocial.ToString(), 0);
            UpdateElement(listElement, PayrollElement.MaxInsHealth.ToString(), 0);

            #endregion

            #region Các phần tử lấy từ module đào tạo

            UpdateElement(listElement, PayrollElement.TrainingHours.ToString(), 0);

            #endregion

            #region Các phần tử lấy từ module đánh giá

            UpdateElement(listElement, PayrollElement.FinalResult.GetString(), 0);

            UpdateElement(listElement, PayrollElement.KPIMonthFinalResult.GetString(), 0);

            UpdateElement(listElement, PayrollElement.DeptKPIsMonthFinalResult.GetString(), 0);

            #endregion

            #region Lấy phần tử tiền tệ

            foreach (var exchangeRateCode in listExchangeRateCode)
            {
                UpdateElement(listElement, PayrollElement.ExchangeRate.ToString() + "_" + exchangeRateCode, 0);
            }

            #endregion

            return listElement;
        }

        private Dictionary<string, object> CreateDefaultElements()
        {
            var listElement = new Dictionary<string, object>();
            UpdateElement(listElement, AllowanceElement.UnusualAllowanceAmount.ToString(), 0);
            UpdateElement(listElement, AllowanceElement.WorkPaidNormalShiftOver4Hour.ToString(), 0);

            return listElement;
        }

        private void UpdateElement(Dictionary<string, object> listElement,
            string elementName, object value)
        {
            if (listElement.ContainsKey(elementName))
            {
                //update giá trị mới
                listElement[elementName] = value;
            }
            else
            {
                listElement.Add(elementName, value);
                Trace.WriteLine(elementName);
            }
        }

        private void UpdateElement(Dictionary<string, object> listElement,
            string elementName, double value, bool allowSum)
        {
            if (listElement.ContainsKey(elementName) && allowSum)
            {
                var oldValue = listElement[elementName].TryGetValue<double>();
                listElement[elementName] = oldValue + value;//công thêm vào
            }
            else
            {
                UpdateElement(listElement, elementName, value);
            }
        }

        private void UpdateElement(Dictionary<string, object> listElement,
            string elementName, int value, bool allowSum)
        {
            if (listElement.ContainsKey(elementName) && allowSum)
            {
                var oldValue = listElement[elementName].TryGetValue<int>();
                listElement[elementName] = oldValue + value;//công thêm vào
            }
            else
            {
                UpdateElement(listElement, elementName, value);
            }
        }

        #endregion

    }
}
