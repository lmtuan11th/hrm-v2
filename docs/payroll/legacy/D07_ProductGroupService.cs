using Ems.Hris.Service;
using System;
using System.Collections.Generic;
using System.Linq;
using System.Text;
using System.Threading.Tasks;
using RedExpress.Helper.Utility;
using System.Collections;
using Ems.Hris.Data;
using Ems.Hris.Entity;
using Ems.Hris.Model;
using RedExpress.Helper.Data;
using RedExpress.Interface;
using Ems.Hris.Util;
using RedExpress.Helper.Linq;
using RedExpress.Helper.Errors;
using RedExpress.CalcEngine;
using System.Diagnostics;
using Ems.Hris.M02;

namespace Ems.Hris.M07
{
    public class D07_ProductGroupService : ModelService
    {
        #region Properties

        #endregion

        #region Constructors

        public D07_ProductGroupService()
        {
            EntityType = typeof(D07_ProductGroup);
            ModelType = typeof(D07_ProductGroupModel);
            DeletionMode = DeletionMode.MarkDelete;

            CollectionDeletionMode = DeletionMode.Delete;
            AllowCollectionFields = AllowDeleteCollection = true;

            CollectionFields.Add(ModelNames.D07_ProductGroupDetailModel, D07_ProductGroupDetailModel.FieldNames.ProductGroupID);
        }

        #endregion

        #region Operations

        public override IList GetList(PageDataInfo pageInfo)
        {
            using (DataAccessHelper helper = new DataAccessHelper())
            {
                AddParentSelectionField(helper, pageInfo, D03_OrgStructure.FieldNames.OrgStructureName,
                    D07_ProductGroupModel.FieldNames.OrgStructureName, D07_ProductGroup.FieldNames.OrgStructureID);

                AddParentSelectionField(helper, pageInfo, D03_OrgStructure.FieldNames.Code,
                   D07_ProductGroupModel.FieldNames.OrgStructureCode, D07_ProductGroup.FieldNames.OrgStructureID);

                AddParentSelectionField(helper, pageInfo, C03_Currency.FieldNames.CurrencyName,
                    D07_ProductGroupModel.FieldNames.CurrencyName, D07_ProductGroup.FieldNames.CurrencyID);

                AddParentSelectionField(helper, pageInfo, C07_ProductGroupType.FieldNames.ProductGroupTypeName,
                    C07_ProductGroupTypeModel.FieldNames.ProductGroupTypeName, D07_ProductGroup.FieldNames.ProductGroupTypeID);

                if (pageInfo != null && pageInfo.FilterFields != null)
                {
                    var filterMonthYear = pageInfo.FilterFields.Where(s => s.Name == D07_ProductGroupModel.FieldNames.MonthYear).FirstOrDefault();
                    if (filterMonthYear != null && filterMonthYear.FilterValue1 != null)
                    {
                        var monthYear = filterMonthYear.FilterValue1.TryGetValue<DateTime>();

                        filterMonthYear.FilterValue1 = monthYear.AddDays(1 - monthYear.Day);
                    }
                }
            }

            return base.GetList(pageInfo);
        }

        #endregion

        #region CalculateProductGroup

        public void CalculateProductGroup(Guid userID, DateTime payrollMonth,
            Guid[] listOrgStructureID, Guid[] listEmployeeID, Guid[] listProductGroupTypeID, Guid processID)
        {
            using (DataAccessHelper processHelper = new DataAccessHelper())
            {
                #region Tạo D02_Process

                processHelper.WithoutLogTracking = true;
                processHelper.WithoutCodeGeneration = true;
                processHelper.WithoutDataValidation = true;
                processHelper.AutoDetectChangesEnabled = false;
                var processService = new D02_ProcessService();

                var processInfo = processService.CreateProcess(processHelper,
                    userID, payrollMonth, listOrgStructureID, listEmployeeID,
                    processID, OtherResource.D07_ProductGroupTable.ToString());

                #endregion

                if (processInfo != null && processInfo.Status == ProcessStatus.Processing.ToString())
                {
                    try
                    {
                        #region Khởi tạo dữ liệu

                        var listAllEmployeeID = new List<Guid>();
                        var listAllOrgStructureID = new List<Guid>();

                        DateTime fromDate = payrollMonth.Date;//Đầu tháng, cuối tháng
                        DateTime toDate = fromDate.AddMonths(1).AddSeconds(-1);
                        DateTime midMonth = new DateTime(toDate.Year, toDate.Month, 15); //Ngày 15 giữa tháng

                        object lockObject = new object();//Chạy Parallel không bị xung đột
                        payrollMonth = payrollMonth.Date.AddDays(1 - payrollMonth.Day);

                        var productGroupQueryable = processHelper.CreateQueryable<D07_ProductGroup>(Guid.Empty, s =>
                            s.MonthYear.HasValue && s.MonthYear == payrollMonth);

                        var listProductGroupOtherID = productGroupQueryable.Where(s => s.ProductGroupTypeID.HasValue
                            && s.C07_ProductGroupType != null && !string.IsNullOrEmpty(s.C07_ProductGroupType.Code)
                            && s.C07_ProductGroupType.Code == AppSettings.ProductGroupTypeCodeOther)
                            .Select(s => s.ID).ToArray();

                        if (listOrgStructureID != null && listOrgStructureID.Count() > 0)
                        {
                            productGroupQueryable = productGroupQueryable.Where(s => s.OrgStructureID.HasValue && listOrgStructureID.Contains(s.OrgStructureID.Value));

                            listAllOrgStructureID.AddRange(listOrgStructureID);
                        }

                        if (listProductGroupTypeID != null && listProductGroupTypeID.Count() > 0)
                        {
                            productGroupQueryable = productGroupQueryable.Where(s => s.ProductGroupTypeID.HasValue && listProductGroupTypeID.Contains(s.ProductGroupTypeID.Value));
                        }

                        var listProductGroupID = productGroupQueryable.Select(s => s.ID).ToArray();

                        if (listProductGroupID != null && listProductGroupID.Count() > 0)
                        {
                            listAllEmployeeID = processHelper.CreateQueryable<D07_ProductGroupDetail>(Guid.Empty, s =>
                                s.ProductGroupID.HasValue && listProductGroupID.Contains(s.ProductGroupID.Value)
                                && s.EmployeeID.HasValue && !string.IsNullOrEmpty(s.Status) && s.Status != ProductStatus.Machine.ToString())
                                .Select(s => s.EmployeeID.Value).Distinct().ToList();
                        }

                        var listProductGroupOrgID = productGroupQueryable.Where(s => s.OrgStructureID.HasValue)
                            .Select(s => s.OrgStructureID).Distinct().ToArray();

                        if (listProductGroupOrgID != null && listProductGroupOrgID.Count() > 0)
                        {
                            listAllOrgStructureID.AddRange(listProductGroupOrgID);

                            var listHisEmployeeID = processHelper.CreateQueryable<D04_WorkHistory>(Guid.Empty, s =>
                                s.DateEffective <= toDate && s.EmployeeID.HasValue
                                && s.OrgStructureID.HasValue && listProductGroupOrgID.Contains(s.OrgStructureID)
                                && s.DateEffective.HasValue && (!s.DateQuit.HasValue || s.DateQuit > payrollMonth))
                                .GroupBy(d => d.EmployeeID)
                                .Select(d => d.OrderByDescending(p => p.DateEffective).FirstOrDefault())
                                .Select(d => d.EmployeeID).ToList();

                            if (listHisEmployeeID != null && listHisEmployeeID.Count > 0)
                            {
                                listAllEmployeeID.AddRange(listHisEmployeeID);
                            }
                        }

                        listAllOrgStructureID = listAllOrgStructureID.Distinct().ToList();

                        var pluralityQueryable = processHelper.CreateQueryable<D04_Plurality>(Guid.Empty, s =>
                            s.EmployeeID.HasValue && s.DateEffective.HasValue && s.DateEffective <= toDate
                            && (!s.DateExpiry.HasValue || (s.DateExpiry.HasValue && s.DateExpiry >= fromDate))
                            && !string.IsNullOrEmpty(s.PluralityType) && (s.PluralityType == PluralityType.LineLeader.ToString()
                            || s.PluralityType == PluralityType.SUB.ToString() || s.PluralityType == PluralityType.Other.ToString()));

                        var productAnalysisQueryable = processHelper.CreateQueryable<D07_ProductAnalysis>(Guid.Empty,
                            s => s.PayrollMonth.HasValue && s.PayrollMonth == payrollMonth
                            && !string.IsNullOrEmpty(s.AnalysisType) && (s.AnalysisType == ProductAnalysisType.Employee.ToString()
                            || s.AnalysisType == ProductAnalysisType.Department.ToString()));

                        if (listAllOrgStructureID != null && listAllOrgStructureID.Count > 0)
                        {
                            pluralityQueryable = pluralityQueryable.Where(s => s.OrgStructureID.HasValue
                                && listAllOrgStructureID.Contains(s.OrgStructureID.Value));

                            var listPluralityEmpID = pluralityQueryable.Where(s => s.EmployeeID.HasValue
                                && (!s.D04_Employee.DateQuit.HasValue || s.D04_Employee.DateQuit > payrollMonth))
                                .Select(s => s.EmployeeID).ToList();

                            if (listPluralityEmpID != null && listPluralityEmpID.Count > 0)
                            {
                                listAllEmployeeID.AddRange(listPluralityEmpID);
                            }

                            var listProductAnalysisEmpID = productAnalysisQueryable.Where(s => s.EmployeeID.HasValue
                                && s.OrgStructureID.HasValue && listAllOrgStructureID.Contains(s.OrgStructureID.Value)
                                && ((s.Amount7.HasValue && s.Amount7 > 0) || (s.Amount8.HasValue && s.Amount8 > 0)))
                                .Select(s => s.EmployeeID).Distinct().ToList();

                            if (listProductAnalysisEmpID != null && listProductAnalysisEmpID.Count > 0)
                            {
                                listAllEmployeeID.AddRange(listProductAnalysisEmpID);
                            }
                        }

                        var listPlurality = pluralityQueryable
                            .Select(s => new
                            {
                                s.ID,
                                s.EmployeeID,
                                s.OrgStructureID,
                                s.PluralityType,
                                s.DateEffective,
                                s.DateExpiry,
                                s.RatePlurality,
                                s.IsMain,
                                s.ProductivityType,
                                EmpOrgStructureID = s.D04_Employee.OrgStructureID
                            }).ToArray();

                        var listProductAnalysis = productAnalysisQueryable
                            .Select(s => new
                            {
                                s.ID,
                                s.EmployeeID,
                                s.AnalysisType,
                                s.OrgStructureID,
                                HisOrgStructureID = s.D04_WorkHistory.OrgStructureID,
                                s.Amount3,
                                s.Amount7,
                                s.Amount8,
                                s.PaidWorkHours
                            }).ToArray();

                        var isLocked = false;
                        int processedRowCount = 0;
                        int pageSize = 100;

                        if (AppSettings.ProductGroupPageSize > 0)
                        {
                            pageSize = AppSettings.ProductGroupPageSize;
                        }

                        //Khai báo cấu hình chạy song song
                        var parallelOptions = new ParallelOptions
                        {
                            //Nếu cần debug thì tạm set về 1
                            MaxDegreeOfParallelism = -1
                        };

                        var listProductGroup = productGroupQueryable.ToArray();

                        var dateStart = productGroupQueryable.Where(s => s.DateFrom.HasValue).OrderBy(s => s.DateFrom).Select(s => s.DateFrom).FirstOrDefault();
                        var dateEnd = productGroupQueryable.Where(s => s.DateTo.HasValue).OrderByDescending(s => s.DateTo).Select(s => s.DateTo).FirstOrDefault();

                        var listProGroupTypeID = listProductGroup.Where(s => s.ProductGroupTypeID.HasValue)
                            .Select(s => s.ProductGroupTypeID).Distinct().ToArray();

                        var listProductGroupType = processHelper.CreateQueryable<C07_ProductGroupType>(Guid.Empty, s =>
                            listProGroupTypeID.Contains(s.ID))
                            .Select(s => new
                            {
                                s.ID,
                                s.FormulaWorkDay,
                                s.FormulaAmount,
                                s.FormulaAmount2,
                                s.ProductGroupType
                            }).ToArray();

                        var listLeaveType = processHelper.CreateQueryable<C06_LeaveType>(Guid.Empty)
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

                        var listLeaveTypeCode = listLeaveType.Where(s => !string.IsNullOrEmpty(s.Code)).Select(s => s.Code).ToArray();
                        var listOvertimeTypeCode = listOvertimeType.Where(s => !string.IsNullOrEmpty(s.Code)).Select(s => s.Code).ToArray();
                        var listPluralityType = AppHelper.GetEnumDataInfo(typeof(PluralityType)).Select(s => s.Name).ToArray();

                        var listDefaultElement = CreateDefaultElements(listLeaveTypeCode, listOvertimeTypeCode, listPluralityType);

                        var listProductGroupDetail = new List<D07_ProductGroupDetail>();

                        #endregion

                        #region Tính tổng giờ công quy đổi

                        listAllEmployeeID = listAllEmployeeID.Distinct().ToList();

                        foreach (var listSelectedEmployeeID in listAllEmployeeID.Chunk(pageSize))
                        {
                            using (DataAccessHelper helper = new DataAccessHelper())
                            {
                                #region Tải dữ liệu cho từng page phân trang

                                var listEmployee = helper.CreateQueryable<D04_Employee>(Guid.Empty, s => listSelectedEmployeeID.Contains(s.ID))
                                    .Select(s => new
                                    {
                                        s.ID,
                                        s.Code,
                                        s.EmployeeName,
                                        s.DateEmployment,
                                        s.DateEndProbation
                                    }).ToArray();

                                var listEmpKPI = helper.CreateQueryable<D11_EmpKPI>(Guid.Empty, s => s.DateFrom.HasValue && s.DateTo.HasValue
                                    && s.DateFrom <= payrollMonth && s.DateTo >= payrollMonth
                                    && s.EmployeeID.HasValue && listSelectedEmployeeID.Contains(s.EmployeeID.Value)
                                    && !string.IsNullOrEmpty(s.KPIType) && s.KPIType == KPIEmpType.KPIEmpTypeMonth.ToString())
                                    .Select(s => new
                                    {
                                        s.ID,
                                        s.EmployeeID,
                                        s.RatingID,
                                        s.C11_Rating.Point,
                                        s.FinalResult
                                    }).ToArray();

                                var listWorkHistory = helper.CreateQueryable<D04_WorkHistory>(Guid.Empty, d => d.DateEffective <= toDate
                                    && d.EmployeeID.HasValue && listSelectedEmployeeID.Contains(d.EmployeeID.Value)).GroupBy(d => d.EmployeeID)
                                    .Select(d => d.OrderByDescending(p => p.DateEffective).FirstOrDefault()).Select(d => new
                                    {
                                        d.ID,
                                        d.EmployeeID,
                                        d.DateEffective,
                                        d.OrgStructureID,
                                        d.D04_Employee.DateEndProbation,
                                        EmpLevelBonusRate = d.C04_EmployeeLevel.BonusRate,
                                        EmpLevelCode = d.C04_EmployeeLevel.Code,
                                        LaborFormBonusRate = d.C04_LaborForm.BonusRate,
                                        EmployeeTypeBonusRate = d.C04_EmployeeType.BonusRate,
                                        JobTitleBonusRate = d.C04_JobTitle.BonusRate,
                                        JobTitleCode = d.C04_JobTitle.Code
                                    }).ToList();

                                var listAttendance = helper.CreateQueryable<D06_Attendance>(Guid.Empty, s =>
                                    s.EmployeeID.HasValue && listSelectedEmployeeID.Contains(s.EmployeeID.Value)
                                    && s.AttendanceMonth.HasValue && s.AttendanceMonth == payrollMonth)
                                    .Select(s => new
                                    {
                                        s.ID,
                                        s.EmployeeID,
                                        s.PaidWorkDay,
                                        s.WorkHistoryID,
                                        s.AttendanceMonth,
                                        s.LeaveTypeID1,
                                        s.LeaveTypeID2,
                                        s.LeaveTypeID3,
                                        s.LeaveTypeID4,
                                        s.LeaveTypeID5,
                                        s.LeaveTypeID6,
                                        s.LeaveHours1,
                                        s.LeaveHours2,
                                        s.LeaveHours3,
                                        s.LeaveHours4,
                                        s.LeaveHours5,
                                        s.LeaveHours6,
                                        s.OvertimeTypeID1,
                                        s.OvertimeTypeID2,
                                        s.OvertimeTypeID3,
                                        s.OvertimeTypeID4,
                                        s.OvertimeTypeID5,
                                        s.OvertimeTypeID6,
                                        s.OvertimeTypeID7,
                                        s.OvertimeTypeID8,
                                        s.OvertimeHours1,
                                        s.OvertimeHours2,
                                        s.OvertimeHours3,
                                        s.OvertimeHours4,
                                        s.OvertimeHours5,
                                        s.OvertimeHours6,
                                        s.OvertimeHours7,
                                        s.OvertimeHours8,
                                        s.PaidLeaveHours,
                                        s.WeekendHours,
                                        s.WeekendNightHours,
                                        s.HolidayHours,
                                        s.HolidayNightHours
                                    }).ToArray();

                                var listAttendanceID = listAttendance.Select(s => s.ID).ToArray();
                                var listAttendanceItem = helper.CreateQueryable<D06_AttendanceItem>(Guid.Empty, s =>
                                    s.AttendanceID.HasValue && listAttendanceID.Contains(s.AttendanceID.Value))
                                    .Select(s => new
                                    {
                                        s.ID,
                                        s.AttendanceID,
                                        s.AttendanceDate,
                                        s.WorkPaidHours,
                                        LeaveTypeCode1 = s.C06_LeaveType.Code,
                                        LeaveTypeCode2 = s.C06_LeaveType1.Code,
                                        LeaveTypeCode3 = s.C06_LeaveType2.Code,
                                        s.LeaveHours1,
                                        s.LeaveHours2,
                                        s.LeaveHours3,
                                        OvertimeType1 = s.C06_OvertimeType.Code,
                                        OvertimeType2 = s.C06_OvertimeType1.Code,
                                        OvertimeType3 = s.C06_OvertimeType2.Code,
                                        OvertimeType4 = s.C06_OvertimeType3.Code,
                                        OvertimeRate1 = s.C06_OvertimeType.OvertimeRate,
                                        OvertimeRate2 = s.C06_OvertimeType1.OvertimeRate,
                                        OvertimeRate3 = s.C06_OvertimeType2.OvertimeRate,
                                        OvertimeRate4 = s.C06_OvertimeType3.OvertimeRate,
                                        s.OvertimeHours1,
                                        s.OvertimeHours2,
                                        s.OvertimeHours3,
                                        s.OvertimeHours4,
                                        s.PregnancyHours,
                                        s.NightShiftHours,
                                        s.WeekendHours,
                                        s.WeekendNightHours,
                                        s.HolidayHours,
                                        s.HolidayNightHours
                                    }).ToArray();

                                var listD10Attendance = helper.CreateQueryable<D10_Attendance>(Guid.Empty, s => s.EmployeeID.HasValue
                                    && listSelectedEmployeeID.Contains(s.EmployeeID.Value) && s.DateClass.HasValue
                                    && s.DateClass >= fromDate && s.DateClass <= toDate)
                                    .Select(s => new
                                    {
                                        s.ID,
                                        s.EmployeeID,
                                        s.DateClass,
                                        s.TotalHours
                                    }).ToArray();

                                var listDicPayrollDetail = new Dictionary<Guid, Dictionary<Dictionary<Guid, DateTime>, Dictionary<string, string>>>();
                                if (dateStart.HasValue && dateEnd.HasValue)
                                {
                                    var listPayrollDetail = helper.CreateQueryable<D07_PayrollDetail>(Guid.Empty, s => s.D07_Payroll != null && s.D07_Payroll.PayrollMonth.HasValue
                                        && s.D07_Payroll.PayrollMonth >= dateStart && s.D07_Payroll.PayrollMonth <= dateEnd
                                        && s.D07_Payroll.EmployeeID.HasValue && listSelectedEmployeeID.Contains(s.D07_Payroll.EmployeeID.Value))
                                        .GroupBy(s => new { s.D07_Payroll.EmployeeID, s.D07_Payroll.PayrollMonth }).ToArray();

                                    Parallel.ForEach(listPayrollDetail, parallelOptions, (payrollDetailByYears) =>
                                    {
                                        var dicGroupEmp = new Dictionary<Dictionary<Guid, DateTime>, Dictionary<string, string>>();

                                        Parallel.ForEach(payrollDetailByYears, parallelOptions, (payrollDetail) =>
                                        {
                                            var dicValue = new Dictionary<string, string>();
                                            var dicKey = new Dictionary<Guid, DateTime>();

                                            Parallel.For(1, 200, parallelOptions, (int i) =>
                                            {
                                                if (!payrollDetail.GetPropertyValue(AppConstants.Element + i).IsNullOrEmpty()
                                                    && !dicValue.ContainsKey(payrollDetail.GetPropertyValue(AppConstants.Element + i).GetString()))
                                                {
                                                    lock (lockObject)
                                                    {
                                                        dicValue.Add(payrollDetail.GetPropertyValue(AppConstants.Element + i).GetString(),
                                                            payrollDetail.GetPropertyValue(AppConstants.Value + i).GetString());
                                                    }
                                                }
                                            });

                                            lock (lockObject)
                                            {
                                                dicKey.Add(payrollDetailByYears.Key.EmployeeID.Value, payrollDetailByYears.Key.PayrollMonth.Value);

                                                dicGroupEmp.Add(dicKey, dicValue);
                                            }
                                        });

                                        lock (lockObject)
                                        {
                                            listDicPayrollDetail.Add(Guid.NewGuid(), dicGroupEmp);
                                        }
                                    });
                                }

                                var productGroupDetailQueryable = helper.CreateQueryable<D07_ProductGroupDetail>(Guid.Empty, s =>
                                    s.EmployeeID.HasValue && listSelectedEmployeeID.Contains(s.EmployeeID.Value)
                                    && s.D07_ProductGroup != null && s.D07_ProductGroup.MonthYear.HasValue
                                    && s.D07_ProductGroup.MonthYear == payrollMonth && s.ProductGroupID.HasValue);

                                var listProductGroupDetailOther = productGroupDetailQueryable.Where(s => listProductGroupOtherID.Contains(s.ProductGroupID.Value))
                                    .Select(s => new
                                    {
                                        s.ID,
                                        s.EmployeeID,
                                        s.ProductGroupID,
                                        s.AmoutSalary
                                    }).ToArray();

                                productGroupDetailQueryable = productGroupDetailQueryable.Where(s => listProductGroupID.Contains(s.ProductGroupID.Value));

                                var listProductGroupDetailManual = productGroupDetailQueryable.Where(s => !string.IsNullOrEmpty(s.Status)
                                    && s.Status == ProductStatus.Manual.ToString()).ToArray();

                                var listProductGroupDetailAddNew = productGroupDetailQueryable.Where(s => !string.IsNullOrEmpty(s.Status)
                                    && s.Status == ProductStatus.AddNew.ToString()).ToArray();

                                var listExtraValue = helper.CreateQueryable<D02_ExtraValue>(Guid.Empty, d => d.ExtraFieldID.HasValue
                                    && d.D02_ExtraField.FieldName == AppConstants.IsTrainingJob)
                                    .Select(s => new
                                    {
                                        s.ObjectID,
                                        s.D02_ExtraField.ObjectName,
                                        s.D02_ExtraField.FieldName
                                    }).ToArray();

                                productGroupDetailQueryable = productGroupDetailQueryable.Where(s => !string.IsNullOrEmpty(s.Status) && s.Status == ProductStatus.Machine.ToString());

                                if (!helper.CheckLock(userID, productGroupDetailQueryable.Select(d => d.D07_ProductGroup).ToArray()))
                                {
                                    var deletedCount = helper.DeleteObject(productGroupDetailQueryable);
                                }
                                else
                                {
                                    isLocked = true;
                                }

                                #endregion

                                #region Tính lại những item có trạng thái là Manual

                                foreach (var item in listProductGroupDetailManual)
                                {
                                    if (item.ProductGroupID.HasValue)
                                    {
                                        var productGroup = listProductGroup.Where(s => s.ID == item.ProductGroupID).FirstOrDefault();

                                        if (productGroup != null)
                                        {
                                            if (productGroup.ProductGroupTypeID.HasValue)
                                            {
                                                double salaryBudget = productGroup.SalaryBudget.GetString().Decrypt().TryGetValue<double>();
                                                double salaryBudget2 = productGroup.SalaryBudget2.GetString().Decrypt().TryGetValue<double>();

                                                var listElement = listDefaultElement.ToDictionary(d => d.Key, d => d.Value);
                                                RedCalcEngine calcEngine = new RedCalcEngine();
                                                calcEngine.Variables = listElement;

                                                var productGroupType = listProductGroupType.Where(s => s.ID == productGroup.ProductGroupTypeID).FirstOrDefault();
                                                if (productGroupType != null && !string.IsNullOrEmpty(productGroupType.FormulaWorkDay))
                                                {
                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.AmountProductTypeSalary.GetString()))
                                                    {
                                                        var amountProductTypeSalary = listProductGroupDetailOther.Where(s => s.EmployeeID.HasValue
                                                            && s.EmployeeID == item.EmployeeID).Sum(s => s.AmoutSalary.GetString().Decrypt().TryGetValue<double>());

                                                        UpdateElement(listElement, ProductGroupElement.AmountProductTypeSalary.GetString(), amountProductTypeSalary);
                                                    }

                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.PaidWorkDay.GetString()))
                                                    {
                                                        UpdateElement(listElement, ProductGroupElement.PaidWorkDay.GetString(), item.PaidWorkDays);
                                                    }

                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.PersonalRate.GetString()))
                                                    {
                                                        UpdateElement(listElement, ProductGroupElement.PersonalRate.GetString(), item.Rate.GetDouble());
                                                    }

                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.ConversedWorkHours.GetString()))
                                                    {
                                                        UpdateElement(listElement, ProductGroupElement.ConversedWorkHours.GetString(), item.ConversedWorkHours.GetDouble());
                                                    }

                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.AmountSalary.GetString()))
                                                    {
                                                        UpdateElement(listElement, ProductGroupElement.AmountSalary.GetString(), item.AmoutSalary.GetString().Decrypt().TryGetValue<double>());
                                                    }

                                                    if (item.EmployeeID.HasValue)
                                                    {
                                                        var empKPI = listEmpKPI.Where(s => s.EmployeeID.HasValue && s.EmployeeID == item.EmployeeID).FirstOrDefault();
                                                        if (empKPI != null)
                                                        {
                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.FinalResult.GetString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.FinalResult.GetString(), empKPI.FinalResult.GetDouble());
                                                            }

                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.Point.GetString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.Point.GetString(), empKPI.Point.GetDouble());
                                                            }
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.GSDSubOrg.GetString()))
                                                        {
                                                            var sSDSubOrg = listProductAnalysis.Where(s => !string.IsNullOrEmpty(s.AnalysisType)
                                                                && s.AnalysisType == ProductAnalysisType.Employee.ToString()
                                                                && s.EmployeeID.HasValue && s.EmployeeID == item.EmployeeID).Sum(s => s.Amount3.GetDouble());

                                                            UpdateElement(listElement, ProductGroupElement.GSDSubOrg.GetString(), sSDSubOrg);
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.GSDInLineEmp.GetString()))
                                                        {
                                                            if (productGroup.OrgStructureID.HasValue)
                                                            {
                                                                var gSDInLineEmp = listProductAnalysis.Where(s => s.EmployeeID.HasValue && s.EmployeeID == item.EmployeeID
                                                                    && !string.IsNullOrEmpty(s.AnalysisType) && s.AnalysisType == ProductAnalysisType.Employee.ToString()
                                                                    && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID)
                                                                    .Sum(s => s.Amount7.GetDouble());

                                                                UpdateElement(listElement, ProductGroupElement.GSDInLineEmp.GetString(), gSDInLineEmp);
                                                            }
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.GSDInLineEmpV2.GetString()))
                                                        {
                                                            if (productGroup.OrgStructureID.HasValue)
                                                            {
                                                                var gSDInLineEmp = listProductAnalysis.Where(s => s.EmployeeID.HasValue && s.EmployeeID == item.EmployeeID
                                                                    && !string.IsNullOrEmpty(s.AnalysisType) && s.AnalysisType == ProductAnalysisType.Employee.ToString()
                                                                    && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID)
                                                                    .Sum(s => s.Amount8.GetDouble());

                                                                UpdateElement(listElement, ProductGroupElement.GSDInLineEmpV2.GetString(), gSDInLineEmp);
                                                            }
                                                        }

                                                        var workHistory = listWorkHistory.Where(s => s.EmployeeID.HasValue && s.EmployeeID == item.EmployeeID).FirstOrDefault();
                                                        if (workHistory != null)
                                                        {
                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.IsProbation.GetString()))
                                                            {
                                                                if (workHistory.DateEndProbation.HasValue && workHistory.DateEndProbation > midMonth)
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.IsProbation.GetString(), 1);
                                                                }
                                                            }

                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.JobTitleCode.GetString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.JobTitleCode.GetString(), workHistory.JobTitleCode);
                                                            }
                                                        }
                                                    }

                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.TotalWorkPaidHoursInOrg.GetString()))
                                                    {
                                                        if (productGroup.OrgStructureID.HasValue)
                                                        {
                                                            var lineLeaderOrgID = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == item.EmployeeID
                                                                && !string.IsNullOrEmpty(s.PluralityType) && s.PluralityType == PluralityType.LineLeader.ToString()
                                                                && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID)
                                                                .Select(s => s.OrgStructureID).FirstOrDefault();

                                                            if (lineLeaderOrgID != null)
                                                            {
                                                                var totalWorkPaidHoursInOrg = listProductAnalysis.Where(s => !string.IsNullOrEmpty(s.AnalysisType)
                                                                    && s.AnalysisType == ProductAnalysisType.Department.ToString() && s.OrgStructureID.HasValue
                                                                    && s.OrgStructureID == lineLeaderOrgID).Sum(s => s.PaidWorkHours.GetDouble());

                                                                UpdateElement(listElement, ProductGroupElement.TotalWorkPaidHoursInOrg.GetString(), totalWorkPaidHoursInOrg);
                                                            }
                                                        }
                                                    }

                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.SalaryBudget.GetString()))
                                                    {
                                                        UpdateElement(listElement, ProductGroupElement.SalaryBudget.GetString(), salaryBudget);
                                                    }

                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.SalaryBudget2.GetString()))
                                                    {
                                                        UpdateElement(listElement, ProductGroupElement.SalaryBudget2.GetString(), salaryBudget2);
                                                    }

                                                    #region Xủ lý phần tử cho BWACO

                                                    if (productGroup.DateFrom.HasValue && productGroup.DateTo.HasValue)
                                                    {
                                                        var dicPayrollValue = new Dictionary<Guid, Dictionary<string, string>>();

                                                        for (DateTime date = productGroup.DateFrom.Value; date <= productGroup.DateTo.Value; date = date.AddMonths(1))
                                                        {
                                                            var payrollDetail = listDicPayrollDetail.Select(s => s.Value).ToArray().Where(s => s.Keys
                                                                .Select(d => d.Keys.FirstOrDefault()).ToArray().Contains(item.EmployeeID.Value)
                                                                && s.Keys.Select(d => d.Values.FirstOrDefault().Month).ToArray().Contains(date.Month))
                                                                .Select(s => s.Values).FirstOrDefault();

                                                            if (payrollDetail != null)
                                                            {
                                                                var payrollElement = payrollDetail.FirstOrDefault();
                                                                if (payrollElement != null)
                                                                {
                                                                    foreach (var itemElement in payrollElement)
                                                                    {
                                                                        var dicElement = new Dictionary<string, string>();
                                                                        if (productGroupType.FormulaWorkDay.Contains(itemElement.Key))
                                                                        {
                                                                            dicElement.Add(itemElement.Key, itemElement.Value);

                                                                            dicPayrollValue.Add(Guid.NewGuid(), dicElement);
                                                                        }
                                                                    }
                                                                }
                                                            }
                                                        }

                                                        if (dicPayrollValue != null && dicPayrollValue.Count() > 0)
                                                        {
                                                            var elementValue = dicPayrollValue.Select(s => s.Value).GroupBy(s => s.Select(d => d.Key));

                                                            if (elementValue != null && elementValue.Count() > 0)
                                                            {
                                                                foreach (var itemElement in elementValue)
                                                                {
                                                                    var value = itemElement.Sum(s => s.Values.Sum(d => d.Decrypt().TryGetValue<double>()));

                                                                    UpdateElement(listElement, itemElement.Key.FirstOrDefault().GetString(), value);
                                                                }
                                                            }
                                                        }
                                                    }

                                                    #endregion

                                                    var formulaString = productGroupType.FormulaWorkDay.GetString();
                                                    formulaString = formulaString.Replace("[", "");
                                                    formulaString = formulaString.Replace("]", "");

                                                    var result = calcEngine.Evaluate(formulaString);
                                                    item.ConversedWorkHours = result.GetString().TryGetValue<double>();
                                                }
                                            }
                                        }
                                    }

                                    listProductGroupDetail.Add(item);
                                }

                                #endregion

                                #region Tính lại những item có trạng thái là AddNew

                                foreach (var item in listProductGroupDetailAddNew)
                                {
                                    if (item.ProductGroupID.HasValue)
                                    {
                                        var productGroup = listProductGroup.Where(s => s.ID == item.ProductGroupID).FirstOrDefault();
                                        if (productGroup != null)
                                        {
                                            if (item.EmployeeID.HasValue)
                                            {
                                                var workHistory = listWorkHistory.Where(s => s.EmployeeID == item.EmployeeID).FirstOrDefault();
                                                if (workHistory != null)
                                                {
                                                    var attendance = listAttendance.Where(s => s.EmployeeID == item.EmployeeID).FirstOrDefault();
                                                    item.PaidWorkDays = attendance?.PaidWorkDay.GetDouble();

                                                    if (workHistory.OrgStructureID.HasValue)
                                                    {
                                                        double salaryBudget = productGroup.SalaryBudget.GetString().Decrypt().TryGetValue<double>();
                                                        double salaryBudget2 = productGroup.SalaryBudget2.GetString().Decrypt().TryGetValue<double>();

                                                        if (workHistory.EmpLevelBonusRate.HasValue)
                                                        {
                                                            item.Rate = workHistory.EmpLevelBonusRate.GetDouble();
                                                        }
                                                        else
                                                        {
                                                            item.Rate = workHistory.JobTitleBonusRate.GetDouble();
                                                        }

                                                        if (productGroup.ProductGroupTypeID.HasValue)
                                                        {
                                                            var listElement = listDefaultElement.ToDictionary(d => d.Key, d => d.Value);
                                                            RedCalcEngine calcEngine = new RedCalcEngine();
                                                            calcEngine.Variables = listElement;

                                                            var productGroupType = listProductGroupType.Where(s => s.ID == productGroup.ProductGroupTypeID).FirstOrDefault();
                                                            if (productGroupType != null && !string.IsNullOrEmpty(productGroupType.FormulaWorkDay))
                                                            {
                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.AmountProductTypeSalary.GetString()))
                                                                {
                                                                    var amountProductTypeSalary = listProductGroupDetailOther.Where(s => s.EmployeeID.HasValue
                                                                        && s.EmployeeID == item.EmployeeID).Sum(s => s.AmoutSalary.GetString().Decrypt().TryGetValue<double>());

                                                                    UpdateElement(listElement, ProductGroupElement.AmountProductTypeSalary.GetString(), amountProductTypeSalary);
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.PaidWorkDay.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.PaidWorkDay.GetString(), item.PaidWorkDays.GetDouble());
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.JobTitleCode.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.JobTitleCode.GetString(), workHistory.JobTitleCode);
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.PersonalRate.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.PersonalRate.GetString(), item.Rate.GetDouble());
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.SalaryBudget.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.SalaryBudget.GetString(), salaryBudget);
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.SalaryBudget2.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.SalaryBudget2.GetString(), salaryBudget2);
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.EmpLevelBonusRate.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.EmpLevelBonusRate.GetString(), workHistory.EmpLevelBonusRate.GetDouble());
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.EmpLevelCode.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.EmpLevelCode.GetString(), workHistory.EmpLevelCode);
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.LaborFormBonusRate.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.LaborFormBonusRate.GetString(), workHistory.LaborFormBonusRate.GetDouble());
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.EmployeeTypeBonusRate.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.EmployeeTypeBonusRate.GetString(), workHistory.EmployeeTypeBonusRate.GetDouble());
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.JobTitleBonusRate.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.JobTitleBonusRate.GetString(), workHistory.JobTitleBonusRate.GetDouble());
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.ConversedWorkHours.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.ConversedWorkHours.GetString(), item.ConversedWorkHours.GetDouble());
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.AmountSalary.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.AmountSalary.GetString(), item.AmoutSalary.GetString().Decrypt().TryGetValue<double>());
                                                                }

                                                                var empKPI = listEmpKPI.Where(s => s.EmployeeID.HasValue && s.EmployeeID.Value == item.EmployeeID).FirstOrDefault();
                                                                if (empKPI != null)
                                                                {
                                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.FinalResult.GetString()))
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.FinalResult.GetString(), empKPI.FinalResult.GetDouble());
                                                                    }

                                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.Point.GetString()))
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.Point.GetString(), empKPI.Point.GetDouble());
                                                                    }
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.GSDSubOrg.GetString()))
                                                                {
                                                                    var sSDSubOrg = listProductAnalysis.Where(s => s.EmployeeID.HasValue && s.EmployeeID == item.EmployeeID
                                                                        && !string.IsNullOrEmpty(s.AnalysisType) && s.AnalysisType == ProductAnalysisType.Employee.ToString())
                                                                        .Sum(s => s.Amount3.GetDouble());

                                                                    UpdateElement(listElement, ProductGroupElement.GSDSubOrg.GetString(), sSDSubOrg);
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.GSDInLineEmp.GetString()))
                                                                {
                                                                    if (productGroup.OrgStructureID.HasValue)
                                                                    {
                                                                        var gSDInLineEmp = listProductAnalysis.Where(s => s.EmployeeID.HasValue && s.EmployeeID == item.EmployeeID
                                                                            && !string.IsNullOrEmpty(s.AnalysisType) && s.AnalysisType == ProductAnalysisType.Employee.ToString()
                                                                            && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID)
                                                                            .Sum(s => s.Amount7.GetDouble());

                                                                        UpdateElement(listElement, ProductGroupElement.GSDInLineEmp.GetString(), gSDInLineEmp);
                                                                    }
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.GSDInLineEmpV2.GetString()))
                                                                {
                                                                    if (productGroup.OrgStructureID.HasValue)
                                                                    {
                                                                        var gSDInLineEmp = listProductAnalysis.Where(s => s.EmployeeID.HasValue && s.EmployeeID == item.EmployeeID
                                                                            && !string.IsNullOrEmpty(s.AnalysisType) && s.AnalysisType == ProductAnalysisType.Employee.ToString()
                                                                            && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID)
                                                                            .Sum(s => s.Amount8.GetDouble());

                                                                        UpdateElement(listElement, ProductGroupElement.GSDInLineEmpV2.GetString(), gSDInLineEmp);
                                                                    }
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.TotalWorkPaidHoursInOrg.GetString()))
                                                                {
                                                                    if (productGroup.OrgStructureID.HasValue)
                                                                    {
                                                                        var lineLeaderOrgID = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == item.EmployeeID
                                                                            && !string.IsNullOrEmpty(s.PluralityType) && s.PluralityType == PluralityType.LineLeader.ToString()
                                                                            && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID)
                                                                            .Select(s => s.OrgStructureID).FirstOrDefault();

                                                                        if (lineLeaderOrgID != null)
                                                                        {
                                                                            var totalWorkPaidHoursInOrg = listProductAnalysis.Where(s =>
                                                                                !string.IsNullOrEmpty(s.AnalysisType) && s.AnalysisType == ProductAnalysisType.Department.ToString()
                                                                                && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID)
                                                                                .Sum(s => s.PaidWorkHours.GetDouble());

                                                                            UpdateElement(listElement, ProductGroupElement.TotalWorkPaidHoursInOrg.GetString(), totalWorkPaidHoursInOrg);
                                                                        }
                                                                    }
                                                                }

                                                                double workPaidHours = 0;
                                                                if (attendance != null)
                                                                {
                                                                    #region Lấy số giờ nghỉ trong tháng theo mã loại ngày nghỉ 

                                                                    foreach (var leaveType in listLeaveType)
                                                                    {
                                                                        if (productGroupType.FormulaWorkDay.Contains((ProductGroupElement.LeaveHours.ToString() + "_" + leaveType.Code)))
                                                                        {
                                                                            if (attendance.LeaveTypeID1.HasValue && attendance.LeaveTypeID1 == leaveType.ID)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours1.GetDouble());
                                                                            }

                                                                            if (attendance.LeaveTypeID2.HasValue && attendance.LeaveTypeID2 == leaveType.ID)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours2.GetDouble());
                                                                            }

                                                                            if (attendance.LeaveTypeID3.HasValue && attendance.LeaveTypeID3 == leaveType.ID)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours3.GetDouble());
                                                                            }

                                                                            if (attendance.LeaveTypeID4.HasValue && attendance.LeaveTypeID4 == leaveType.ID)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours4.GetDouble());
                                                                            }

                                                                            if (attendance.LeaveTypeID5.HasValue && attendance.LeaveTypeID5 == leaveType.ID)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours5.GetDouble());
                                                                            }

                                                                            if (attendance.LeaveTypeID6.HasValue && attendance.LeaveTypeID6 == leaveType.ID)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours6.GetDouble());
                                                                            }
                                                                        }
                                                                    }

                                                                    #endregion

                                                                    #region  Lấy số giờ tăng ca trong tháng theo từng loại tăng ca

                                                                    foreach (var overtimeType in listOvertimeType)
                                                                    {
                                                                        if (productGroupType.FormulaWorkDay.Contains((ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code)))
                                                                        {
                                                                            if (attendance.OvertimeTypeID1.HasValue && attendance.OvertimeTypeID1 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours1);
                                                                            }

                                                                            if (attendance.OvertimeTypeID2.HasValue && attendance.OvertimeTypeID2 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours2);
                                                                            }

                                                                            if (attendance.OvertimeTypeID3.HasValue && attendance.OvertimeTypeID3 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours3);
                                                                            }

                                                                            if (attendance.OvertimeTypeID4.HasValue && attendance.OvertimeTypeID4 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours4);
                                                                            }

                                                                            if (attendance.OvertimeTypeID5.HasValue && attendance.OvertimeTypeID5 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours5);
                                                                            }

                                                                            if (attendance.OvertimeTypeID6.HasValue && attendance.OvertimeTypeID6 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours6);
                                                                            }

                                                                            if (attendance.OvertimeTypeID7.HasValue && attendance.OvertimeTypeID7 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours7);
                                                                            }

                                                                            if (attendance.OvertimeTypeID8.HasValue && attendance.OvertimeTypeID8 == overtimeType.ID)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours8);
                                                                            }
                                                                        }
                                                                    }

                                                                    #endregion

                                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.TotalPregnancyHours.GetString()))
                                                                    {
                                                                        var totalPregnancyHours = listAttendanceItem.Where(s => s.AttendanceID.HasValue && s.AttendanceID == attendance.ID)
                                                                            .Sum(s => s.PregnancyHours.GetDouble());

                                                                        UpdateElement(listElement, ProductGroupElement.TotalPregnancyHours.GetString(), totalPregnancyHours);
                                                                    }

                                                                    var plurality = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == item.EmployeeID
                                                                        && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID
                                                                        && (s.RatePlurality.GetDouble() > 0 || (!string.IsNullOrEmpty(s.PluralityType)
                                                                        && s.PluralityType == PluralityType.LineLeader.ToString()))).FirstOrDefault();

                                                                    if (plurality != null)
                                                                    {
                                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.RatePlurality.GetString()))
                                                                        {
                                                                            UpdateElement(listElement, ProductGroupElement.RatePlurality.GetString(), plurality.RatePlurality.GetDouble());
                                                                        }

                                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.IsMain.GetString()))
                                                                        {
                                                                            if (plurality.IsMain.HasValue && plurality.IsMain == true)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.IsMain.GetString(), 1);
                                                                            }
                                                                        }

                                                                        if (plurality.DateEffective.HasValue)
                                                                        {
                                                                            var dateExpiry = toDate;

                                                                            if (plurality.DateExpiry.HasValue)
                                                                            {
                                                                                dateExpiry = plurality.DateExpiry.Value;
                                                                            }

                                                                            var listAttendanceItemByAtt = listAttendanceItem.Where(s => s.AttendanceDate.HasValue
                                                                                && s.AttendanceID.HasValue && s.AttendanceID == attendance.ID
                                                                                && s.AttendanceDate >= plurality.DateEffective && s.AttendanceDate <= plurality.DateExpiry).ToArray();

                                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.WorkHoursPluralityEmp.GetString()))
                                                                            {
                                                                                double totalLeaveHoursEmp = 0;

                                                                                Parallel.ForEach(listAttendanceItemByAtt, parallelOptions, (attendanceItemByAtt) =>
                                                                                {
                                                                                    if (!string.IsNullOrEmpty(attendanceItemByAtt.LeaveTypeCode1) && attendanceItemByAtt.LeaveTypeCode1 == AppSettings.LeaveDayCode)
                                                                                    {
                                                                                        totalLeaveHoursEmp += attendanceItemByAtt.LeaveHours1.GetDouble();
                                                                                    }

                                                                                    if (!string.IsNullOrEmpty(attendanceItemByAtt.LeaveTypeCode2) && attendanceItemByAtt.LeaveTypeCode2 == AppSettings.LeaveDayCode)
                                                                                    {
                                                                                        totalLeaveHoursEmp += attendanceItemByAtt.LeaveHours2.GetDouble();
                                                                                    }

                                                                                    if (!string.IsNullOrEmpty(attendanceItemByAtt.LeaveTypeCode3) && attendanceItemByAtt.LeaveTypeCode3 == AppSettings.LeaveDayCode)
                                                                                    {
                                                                                        totalLeaveHoursEmp += attendanceItemByAtt.LeaveHours3.GetDouble();
                                                                                    }
                                                                                });

                                                                                var listAttendanceItemByeEmp = listAttendanceItem.Where(s => s.AttendanceID.HasValue && s.AttendanceID == attendance.ID
                                                                                    && s.AttendanceDate.HasValue && s.AttendanceDate >= plurality.DateEffective && s.AttendanceDate <= dateExpiry).ToArray();

                                                                                workPaidHours = listAttendanceItemByeEmp.Sum(s => s.WorkPaidHours.GetDouble())
                                                                                              - listAttendanceItemByeEmp.Sum(s => s.PregnancyHours.GetDouble())
                                                                                              + totalLeaveHoursEmp;

                                                                                UpdateElement(listElement, ProductGroupElement.WorkHoursPluralityEmp.GetString(), workPaidHours);
                                                                            }

                                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.TrainningTotalHours.GetString()))
                                                                            {
                                                                                var totalHours = listD10Attendance.Where(s => s.EmployeeID == item.EmployeeID
                                                                                    && s.DateClass >= plurality.DateEffective && s.DateClass <= dateExpiry)
                                                                                    .Sum(s => s.TotalHours.GetDouble());

                                                                                UpdateElement(listElement, ProductGroupElement.TrainningTotalHours.GetString(), totalHours);
                                                                            }

                                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.OvertimePluralityEmp.GetString()))
                                                                            {
                                                                                var overtimePluralityEmp = listAttendanceItemByAtt
                                                                                    .Sum(s => (s.OvertimeHours1.GetDouble() * s.OvertimeRate1.GetDouble())
                                                                                            + (s.OvertimeHours2.GetDouble() * s.OvertimeRate2.GetDouble())
                                                                                            + (s.OvertimeHours3.GetDouble() * s.OvertimeRate3.GetDouble())
                                                                                            + (s.OvertimeHours4.GetDouble() * s.OvertimeRate4.GetDouble())
                                                                                            + (s.NightShiftHours.GetDouble() * 0.3)
                                                                                            + (s.WeekendHours.GetDouble() * 1.3)
                                                                                            + (s.WeekendNightHours.GetDouble() * 1.3)
                                                                                            + (s.HolidayHours.GetDouble() * 1.3)
                                                                                            + (s.HolidayNightHours.GetDouble() * 1.3));

                                                                                UpdateElement(listElement, ProductGroupElement.OvertimePluralityEmp.GetString(), overtimePluralityEmp);
                                                                            }
                                                                        }
                                                                    }


                                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.RatePluralityLessZero.GetString()))
                                                                    {
                                                                        var pluralitySmaller0 = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == item.EmployeeID
                                                                            && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID
                                                                            && s.RatePlurality.GetDouble() <= 0 && (!string.IsNullOrEmpty(s.PluralityType)
                                                                            && s.PluralityType == PluralityType.Other.ToString())).Count();

                                                                        UpdateElement(listElement, ProductGroupElement.RatePluralityLessZero.GetString(), pluralitySmaller0);
                                                                    }

                                                                    var employee = listEmployee.Where(s => s.ID == item.EmployeeID).FirstOrDefault();
                                                                    if (employee != null)
                                                                    {
                                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.IsProbation.GetString()))
                                                                        {
                                                                            if (employee.DateEndProbation.HasValue && employee.DateEndProbation > midMonth)
                                                                            {
                                                                                UpdateElement(listElement, ProductGroupElement.IsProbation.GetString(), 1);
                                                                            }
                                                                        }

                                                                        var isTrainingJob = listExtraValue.Where(d => d.ObjectID == item.EmployeeID && d.ObjectName == ObjectNames.D04_Employee
                                                                            && d.FieldName == AppConstants.IsTrainingJob).FirstOrDefault().TryGetValue<bool>();

                                                                        if (isTrainingJob && employee.DateEmployment.HasValue && employee.DateEndProbation.HasValue
                                                                            && employee.DateEmployment <= toDate && employee.DateEndProbation >= fromDate)
                                                                        {
                                                                            var listAttendanceItemByEmp = listAttendanceItem.Where(s => s.AttendanceDate.HasValue
                                                                                && s.AttendanceID.HasValue && s.AttendanceID == attendance.ID
                                                                                && s.AttendanceDate >= employee.DateEmployment && s.AttendanceDate <= employee.DateEndProbation).ToArray();

                                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.TrainningItemTotalHours.GetString()))
                                                                            {
                                                                                var totalHours = listD10Attendance.Where(s => s.DateClass.HasValue
                                                                                    && s.DateClass >= employee.DateEmployment && s.DateClass <= employee.DateEndProbation)
                                                                                    .Sum(s => s.TotalHours.GetDouble());

                                                                                UpdateElement(listElement, ProductGroupElement.TrainningItemTotalHours.GetString(), totalHours);
                                                                            }

                                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.WorkHoursTraining.GetString()))
                                                                            {
                                                                                double totalLeaveHoursEmp = 0;

                                                                                Parallel.ForEach(listAttendanceItemByEmp, parallelOptions, (attendanceItemByAtt) =>
                                                                                {
                                                                                    if (!string.IsNullOrEmpty(attendanceItemByAtt.LeaveTypeCode1) && attendanceItemByAtt.LeaveTypeCode1 == AppSettings.LeaveDayCode)
                                                                                    {
                                                                                        totalLeaveHoursEmp += attendanceItemByAtt.LeaveHours1.GetDouble();
                                                                                    }

                                                                                    if (!string.IsNullOrEmpty(attendanceItemByAtt.LeaveTypeCode2) && attendanceItemByAtt.LeaveTypeCode2 == AppSettings.LeaveDayCode)
                                                                                    {
                                                                                        totalLeaveHoursEmp += attendanceItemByAtt.LeaveHours2.GetDouble();
                                                                                    }

                                                                                    if (!string.IsNullOrEmpty(attendanceItemByAtt.LeaveTypeCode3) && attendanceItemByAtt.LeaveTypeCode3 == AppSettings.LeaveDayCode)
                                                                                    {
                                                                                        totalLeaveHoursEmp += attendanceItemByAtt.LeaveHours3.GetDouble();
                                                                                    }
                                                                                });

                                                                                var workHoursTraining = listAttendanceItemByEmp.Sum(s => s.WorkPaidHours.GetDouble())
                                                                                                      - listAttendanceItemByEmp.Sum(s => s.PregnancyHours.GetDouble())
                                                                                                      + totalLeaveHoursEmp;

                                                                                UpdateElement(listElement, ProductGroupElement.WorkHoursTraining.GetString(), workHoursTraining);
                                                                            }

                                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.OvertimePluralityEmpTraining.GetString()))
                                                                            {
                                                                                var overtimePluralityEmpTraining = listAttendanceItemByEmp
                                                                                    .Sum(s => (s.OvertimeHours1.GetDouble() * s.OvertimeRate1.GetDouble())
                                                                                            + (s.OvertimeHours2.GetDouble() * s.OvertimeRate2.GetDouble())
                                                                                            + (s.OvertimeHours3.GetDouble() * s.OvertimeRate3.GetDouble())
                                                                                            + (s.OvertimeHours4.GetDouble() * s.OvertimeRate4.GetDouble())
                                                                                            + (s.NightShiftHours.GetDouble() * 0.3)
                                                                                            + (s.WeekendHours.GetDouble() * 1.3)
                                                                                            + (s.WeekendNightHours.GetDouble() * 1.3)
                                                                                            + (s.HolidayHours.GetDouble() * 1.3)
                                                                                            + (s.HolidayNightHours.GetDouble() * 1.3));

                                                                                UpdateElement(listElement, ProductGroupElement.OvertimePluralityEmpTraining.GetString(), overtimePluralityEmpTraining);
                                                                            }
                                                                        }
                                                                    }

                                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.WeekendHours.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.WeekendHours.ToString(), attendance.WeekendHours.GetDouble());
                                                                    }

                                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.WeekendNightHours.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.WeekendNightHours.ToString(), attendance.WeekendNightHours.GetDouble());
                                                                    }

                                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.HolidayHours.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.HolidayHours.ToString(), attendance.HolidayHours.GetDouble());
                                                                    }

                                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.HolidayNightHours.ToString()))
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.HolidayNightHours.ToString(), attendance.HolidayNightHours.GetDouble());
                                                                    }
                                                                }

                                                                var listPluralityByEmp = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == item.EmployeeID).ToArray();
                                                                if (listPluralityByEmp != null && listPluralityByEmp.Count() > 0)
                                                                {
                                                                    foreach (var pluralityType in listPluralityType)
                                                                    {
                                                                        if (productGroupType.FormulaWorkDay.Contains(PayrollElement.CountLineManage.ToString()))
                                                                        {
                                                                            var countPluralityType = listPluralityByEmp.Where(s => !string.IsNullOrEmpty(s.PluralityType)
                                                                                && s.PluralityType == pluralityType).Count();

                                                                            UpdateElement(listElement, PayrollElement.CountLineManage.ToString() + "_" + pluralityType, countPluralityType);
                                                                        }
                                                                    }
                                                                }

                                                                #region Xủ lý phần tử cho BWACO

                                                                if (productGroup.DateFrom.HasValue && productGroup.DateTo.HasValue)
                                                                {
                                                                    var dicPayrollValue = new Dictionary<Guid, Dictionary<string, string>>();

                                                                    for (DateTime date = productGroup.DateFrom.Value; date <= productGroup.DateTo.Value; date = date.AddMonths(1))
                                                                    {
                                                                        var payrollDetail = listDicPayrollDetail.Select(s => s.Value).ToArray().Where(s => s.Keys
                                                                            .Select(d => d.Keys.FirstOrDefault()).ToArray().Contains(item.EmployeeID.Value)
                                                                            && s.Keys.Select(d => d.Values.FirstOrDefault().Month).ToArray().Contains(date.Month))
                                                                            .Select(s => s.Values).FirstOrDefault();

                                                                        if (payrollDetail != null)
                                                                        {
                                                                            var payrollElement = payrollDetail.FirstOrDefault();
                                                                            if (payrollElement != null)
                                                                            {
                                                                                foreach (var itemElement in payrollElement)
                                                                                {
                                                                                    var dicElement = new Dictionary<string, string>();
                                                                                    if (productGroupType.FormulaWorkDay.Contains(itemElement.Key))
                                                                                    {
                                                                                        dicElement.Add(itemElement.Key, itemElement.Value);

                                                                                        dicPayrollValue.Add(Guid.NewGuid(), dicElement);
                                                                                    }
                                                                                }
                                                                            }
                                                                        }
                                                                    }

                                                                    if (dicPayrollValue != null && dicPayrollValue.Count() > 0)
                                                                    {
                                                                        var elementValue = dicPayrollValue.Select(s => s.Value).GroupBy(s => s.Select(d => d.Key));

                                                                        if (elementValue != null && elementValue.Count() > 0)
                                                                        {
                                                                            foreach (var itemElement in elementValue)
                                                                            {
                                                                                var value = itemElement.Sum(s => s.Values.Sum(d => d.Decrypt().TryGetValue<double>()));

                                                                                UpdateElement(listElement, itemElement.Key.FirstOrDefault().GetString(), value);
                                                                            }
                                                                        }
                                                                    }
                                                                }

                                                                #endregion

                                                                var formulaString = productGroupType.FormulaWorkDay.GetString();
                                                                formulaString = formulaString.Replace("[", "");
                                                                formulaString = formulaString.Replace("]", "");

                                                                var result = calcEngine.Evaluate(formulaString);
                                                                item.ConversedWorkHours = result.GetString().TryGetValue<double>();
                                                            }
                                                        }

                                                        lock (lockObject)
                                                        {
                                                            listProductGroupDetail.Add(item);
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }

                                #endregion

                                #region Tính lại những item có trạng thái là Machine

                                Parallel.ForEach(listEmployee, parallelOptions, (employee) =>
                                {
                                    var workHistory = listWorkHistory.Where(s => s.EmployeeID == employee.ID).FirstOrDefault();
                                    if (workHistory != null)
                                    {
                                        var attendance = listAttendance.Where(s => s.EmployeeID == employee.ID).FirstOrDefault();
                                        var paidWorkDays = attendance?.PaidWorkDay.GetDouble();

                                        if (workHistory.OrgStructureID.HasValue)
                                        {
                                            var listProductGroupAnalysis = new List<D07_ProductGroup>();

                                            var productGroupTypeIDs = listProductGroupType.Where(s => !string.IsNullOrEmpty(s.ProductGroupType)
                                                && s.ProductGroupType == ProductGroupType.ProductGroup.ToString())
                                                .Select(s => s.ID).ToArray();

                                            if (productGroupTypeIDs != null && productGroupTypeIDs.Count() > 0)
                                            {
                                                var listProductGroupByOrg = listProductGroup.Where(s => s.OrgStructureID.HasValue && s.OrgStructureID == workHistory.OrgStructureID
                                                    && s.ProductGroupTypeID.HasValue && productGroupTypeIDs.Contains(s.ProductGroupTypeID.Value)).ToList();

                                                if (listProductGroupByOrg != null && listProductGroupByOrg.Count > 0)
                                                {
                                                    lock (lockObject)
                                                    {
                                                        listProductGroupAnalysis.AddRange(listProductGroupByOrg);
                                                    }
                                                }
                                            }

                                            var pluProductGroupTypeIDs = listProductGroupType.Where(s => !string.IsNullOrEmpty(s.ProductGroupType)
                                                && s.ProductGroupType == ProductGroupType.Plurality.ToString())
                                                .Select(s => s.ID).ToArray();

                                            if (pluProductGroupTypeIDs != null && pluProductGroupTypeIDs.Count() > 0)
                                            {
                                                var listPluOrgID = listPlurality.Where(s => s.EmployeeID == employee.ID && s.OrgStructureID.HasValue)
                                                    .Select(s => s.OrgStructureID).Distinct().ToArray();

                                                if (listPluOrgID != null && listPluOrgID.Count() > 0)
                                                {
                                                    var listPluProductGroup = listProductGroup.Where(s => s.OrgStructureID.HasValue && listPluOrgID.Contains(s.OrgStructureID)
                                                        && s.ProductGroupTypeID.HasValue && pluProductGroupTypeIDs.Contains(s.ProductGroupTypeID.Value)).ToList();

                                                    if (listPluProductGroup != null && listPluProductGroup.Count() > 0)
                                                    {
                                                        lock (lockObject)
                                                        {
                                                            listProductGroupAnalysis.AddRange(listPluProductGroup);
                                                        }
                                                    }
                                                }
                                            }

                                            var listAnaProductGroupTypeID = listProductGroupType.Where(s => !string.IsNullOrEmpty(s.ProductGroupType)
                                                && s.ProductGroupType == ProductGroupType.ProductAnalysis.ToString()).Select(s => s.ID).ToArray();

                                            if (listAnaProductGroupTypeID != null && listAnaProductGroupTypeID.Count() > 0)
                                            {
                                                var listAnaOrgID = listProductAnalysis.Where(s => s.EmployeeID == employee.ID
                                                    && s.OrgStructureID.HasValue).Select(s => s.OrgStructureID).Distinct().ToArray();

                                                if (listAnaOrgID != null && listAnaOrgID.Count() > 0)
                                                {
                                                    var listAnaProductGroup = listProductGroup.Where(s => s.OrgStructureID.HasValue
                                                        && listAnaOrgID.Contains(s.OrgStructureID) && s.ProductGroupTypeID.HasValue
                                                        && listAnaProductGroupTypeID.Contains(s.ProductGroupTypeID.Value)).ToList();

                                                    if (listAnaProductGroup != null && listAnaProductGroup.Count() > 0)
                                                    {
                                                        lock (lockObject)
                                                        {
                                                            listProductGroupAnalysis.AddRange(listAnaProductGroup);
                                                        }
                                                    }
                                                }
                                            }

                                            listProductGroupAnalysis = listProductGroupAnalysis.Distinct().ToList();

                                            foreach (var productGroup in listProductGroupAnalysis)
                                            {
                                                double salaryBudget = productGroup.SalaryBudget.GetString().Decrypt().TryGetValue<double>();
                                                double salaryBudget2 = productGroup.SalaryBudget2.GetString().Decrypt().TryGetValue<double>();
                                                string description = string.Empty;

                                                var productGroupDetail = new D07_ProductGroupDetail();
                                                productGroupDetail.ID = Guid.NewGuid();
                                                productGroupDetail.ProductGroupID = productGroup.ID;
                                                productGroupDetail.EmployeeID = employee.ID;
                                                productGroupDetail.Status = ProductStatus.Machine.ToString();
                                                productGroupDetail.PaidWorkDays = paidWorkDays;

                                                if (workHistory.EmployeeTypeBonusRate.HasValue && workHistory.EmployeeTypeBonusRate.GetDouble() > 0)
                                                {
                                                    productGroupDetail.Rate = workHistory.EmployeeTypeBonusRate.GetDouble();
                                                }
                                                else if (workHistory.LaborFormBonusRate.HasValue && workHistory.LaborFormBonusRate.GetDouble() > 0)
                                                {
                                                    productGroupDetail.Rate = workHistory.LaborFormBonusRate.GetDouble();
                                                }
                                                else
                                                {
                                                    productGroupDetail.Rate = workHistory.JobTitleBonusRate.GetDouble();
                                                }

                                                if (productGroup.ProductGroupTypeID.HasValue)
                                                {
                                                    var listElement = listDefaultElement.ToDictionary(d => d.Key, d => d.Value);
                                                    RedCalcEngine calcEngine = new RedCalcEngine();
                                                    calcEngine.Variables = listElement;

                                                    var productGroupType = listProductGroupType.Where(s => s.ID == productGroup.ProductGroupTypeID).FirstOrDefault();
                                                    if (productGroupType != null && !string.IsNullOrEmpty(productGroupType.FormulaWorkDay))
                                                    {
                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.AmountProductTypeSalary.GetString()))
                                                        {
                                                            var amountProductTypeSalary = listProductGroupDetailOther.Where(s => s.EmployeeID.HasValue
                                                                && s.EmployeeID == employee.ID).Sum(s => s.AmoutSalary.GetString().Decrypt().TryGetValue<double>());

                                                            UpdateElement(listElement, ProductGroupElement.AmountProductTypeSalary.GetString(), amountProductTypeSalary);
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.PaidWorkDay.GetString()))
                                                        {
                                                            UpdateElement(listElement, ProductGroupElement.PaidWorkDay.GetString(), productGroupDetail.PaidWorkDays.GetDouble());
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.JobTitleCode.GetString()))
                                                        {
                                                            UpdateElement(listElement, ProductGroupElement.JobTitleCode.GetString(), workHistory.JobTitleCode);
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.IsProbation.GetString()))
                                                        {
                                                            if (employee.DateEndProbation.HasValue && employee.DateEndProbation > midMonth)
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.IsProbation.GetString(), 1);
                                                            }
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.PersonalRate.GetString()))
                                                        {
                                                            UpdateElement(listElement, ProductGroupElement.PersonalRate.GetString(), productGroupDetail.Rate.GetDouble());
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.SalaryBudget.GetString()))
                                                        {
                                                            UpdateElement(listElement, ProductGroupElement.SalaryBudget.GetString(), salaryBudget);
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.EmpLevelBonusRate.GetString()))
                                                        {
                                                            UpdateElement(listElement, ProductGroupElement.EmpLevelBonusRate.GetString(), workHistory.EmpLevelBonusRate.GetDouble());
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.EmpLevelCode.GetString()))
                                                        {
                                                            description += ProductGroupElement.EmpLevelCode.GetString().Translate() + "-" + workHistory.EmpLevelCode + "; ";

                                                            UpdateElement(listElement, ProductGroupElement.EmpLevelCode.GetString(), workHistory.EmpLevelCode);
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.LaborFormBonusRate.GetString()))
                                                        {
                                                            UpdateElement(listElement, ProductGroupElement.LaborFormBonusRate.GetString(), workHistory.LaborFormBonusRate.GetDouble());
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.EmployeeTypeBonusRate.GetString()))
                                                        {
                                                            UpdateElement(listElement, ProductGroupElement.EmployeeTypeBonusRate.GetString(), workHistory.EmployeeTypeBonusRate.GetDouble());
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.JobTitleBonusRate.GetString()))
                                                        {
                                                            UpdateElement(listElement, ProductGroupElement.JobTitleBonusRate.GetString(), workHistory.JobTitleBonusRate.GetDouble());
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.SalaryBudget2.GetString()))
                                                        {
                                                            UpdateElement(listElement, ProductGroupElement.SalaryBudget2.GetString(), salaryBudget2);
                                                        }

                                                        var empKPI = listEmpKPI.Where(s => s.EmployeeID.HasValue && s.EmployeeID.Value == employee.ID).FirstOrDefault();
                                                        if (empKPI != null)
                                                        {
                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.FinalResult.GetString()))
                                                            {
                                                                if (empKPI.FinalResult.GetDouble() > 0)
                                                                {
                                                                    productGroupDetail.Kpi = empKPI.FinalResult.GetDouble();
                                                                }

                                                                UpdateElement(listElement, ProductGroupElement.FinalResult.GetString(), empKPI.FinalResult.GetDouble());
                                                            }

                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.Point.GetString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.Point.GetString(), empKPI.Point.GetDouble());
                                                            }
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.GSDSubOrg.GetString()))
                                                        {
                                                            var sSDSubOrg = listProductAnalysis.Where(s => !string.IsNullOrEmpty(s.AnalysisType)
                                                                && s.AnalysisType == ProductAnalysisType.Employee.ToString() && s.EmployeeID.HasValue
                                                                && s.EmployeeID == employee.ID).Sum(s => s.Amount3.GetDouble());

                                                            UpdateElement(listElement, ProductGroupElement.GSDSubOrg.GetString(), sSDSubOrg);
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.GSDInLineEmp.GetString()))
                                                        {
                                                            if (productGroup.OrgStructureID.HasValue)
                                                            {
                                                                var gSDInLineEmp = listProductAnalysis.Where(s => s.EmployeeID.HasValue && s.EmployeeID == employee.ID
                                                                    && !string.IsNullOrEmpty(s.AnalysisType) && s.AnalysisType == ProductAnalysisType.Employee.ToString()
                                                                    && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID)
                                                                    .Sum(s => s.Amount7.GetDouble());

                                                                UpdateElement(listElement, ProductGroupElement.GSDInLineEmp.GetString(), gSDInLineEmp);
                                                            }
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.GSDInLineEmpV2.GetString()))
                                                        {
                                                            if (productGroup.OrgStructureID.HasValue)
                                                            {
                                                                var gSDInLineEmp = listProductAnalysis.Where(s => s.EmployeeID.HasValue && s.EmployeeID == employee.ID
                                                                    && !string.IsNullOrEmpty(s.AnalysisType) && s.AnalysisType == ProductAnalysisType.Employee.ToString()
                                                                    && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID)
                                                                    .Sum(s => s.Amount8.GetDouble());

                                                                UpdateElement(listElement, ProductGroupElement.GSDInLineEmpV2.GetString(), gSDInLineEmp);
                                                            }
                                                        }

                                                        if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.TotalWorkPaidHoursInOrg.GetString()))
                                                        {
                                                            if (productGroup.OrgStructureID.HasValue)
                                                            {
                                                                var lineLeaderOrgID = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == employee.ID
                                                                    && !string.IsNullOrEmpty(s.PluralityType) && s.PluralityType == PluralityType.LineLeader.ToString()
                                                                    && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID)
                                                                    .Select(s => s.OrgStructureID).FirstOrDefault();

                                                                if (lineLeaderOrgID != null)
                                                                {
                                                                    var totalWorkPaidHoursInOrg = listProductAnalysis.Where(s => s.OrgStructureID.HasValue && s.OrgStructureID == lineLeaderOrgID
                                                                        && !string.IsNullOrEmpty(s.AnalysisType) && s.AnalysisType == ProductAnalysisType.Department.ToString())
                                                                        .Sum(s => s.PaidWorkHours.GetDouble());

                                                                    UpdateElement(listElement, ProductGroupElement.TotalWorkPaidHoursInOrg.GetString(), totalWorkPaidHoursInOrg);

                                                                    description += ProductGroupElement.TotalWorkPaidHoursInOrg.GetString().Translate() + "-" + totalWorkPaidHoursInOrg.GetString() + "; ";
                                                                }
                                                            }
                                                        }

                                                        double workPaidHours = 0;

                                                        if (attendance != null)
                                                        {
                                                            #region Lấy số giờ nghỉ trong tháng theo mã loại ngày nghỉ 

                                                            foreach (var leaveType in listLeaveType)
                                                            {
                                                                if (productGroupType.FormulaWorkDay.Contains((ProductGroupElement.LeaveHours.ToString() + "_" + leaveType.Code)))
                                                                {
                                                                    if (attendance.LeaveTypeID1.HasValue && attendance.LeaveTypeID1 == leaveType.ID)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours1.GetDouble());
                                                                    }

                                                                    if (attendance.LeaveTypeID2.HasValue && attendance.LeaveTypeID2 == leaveType.ID)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours2.GetDouble());
                                                                    }

                                                                    if (attendance.LeaveTypeID3.HasValue && attendance.LeaveTypeID3 == leaveType.ID)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours3.GetDouble());
                                                                    }

                                                                    if (attendance.LeaveTypeID4.HasValue && attendance.LeaveTypeID4 == leaveType.ID)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours4.GetDouble());
                                                                    }

                                                                    if (attendance.LeaveTypeID5.HasValue && attendance.LeaveTypeID5 == leaveType.ID)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours5.GetDouble());
                                                                    }

                                                                    if (attendance.LeaveTypeID6.HasValue && attendance.LeaveTypeID6 == leaveType.ID)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.LeaveHours.ToString() + "_" + leaveType.Code, attendance.LeaveHours6.GetDouble());
                                                                    }
                                                                }
                                                            }

                                                            #endregion

                                                            #region  Lấy số giờ tăng ca trong tháng theo từng loại tăng ca

                                                            foreach (var overtimeType in listOvertimeType)
                                                            {
                                                                if (productGroupType.FormulaWorkDay.Contains((ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code)))
                                                                {
                                                                    if (attendance.OvertimeTypeID1.HasValue && attendance.OvertimeTypeID1 == overtimeType.ID)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours1);
                                                                    }

                                                                    if (attendance.OvertimeTypeID2.HasValue && attendance.OvertimeTypeID2 == overtimeType.ID)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours2);
                                                                    }

                                                                    if (attendance.OvertimeTypeID3.HasValue && attendance.OvertimeTypeID3 == overtimeType.ID)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours3);
                                                                    }

                                                                    if (attendance.OvertimeTypeID4.HasValue && attendance.OvertimeTypeID4 == overtimeType.ID)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours4);
                                                                    }

                                                                    if (attendance.OvertimeTypeID5.HasValue && attendance.OvertimeTypeID5 == overtimeType.ID)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours5);
                                                                    }

                                                                    if (attendance.OvertimeTypeID6.HasValue && attendance.OvertimeTypeID6 == overtimeType.ID)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours6);
                                                                    }

                                                                    if (attendance.OvertimeTypeID7.HasValue && attendance.OvertimeTypeID7 == overtimeType.ID)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours7);
                                                                    }

                                                                    if (attendance.OvertimeTypeID8.HasValue && attendance.OvertimeTypeID8 == overtimeType.ID)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.OvertimeHours.ToString() + "_" + overtimeType.Code, attendance.OvertimeHours8);
                                                                    }
                                                                }
                                                            }

                                                            #endregion

                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.TotalPregnancyHours.GetString()))
                                                            {
                                                                var totalPregnancyHours = listAttendanceItem.Where(s => s.AttendanceID.HasValue && s.AttendanceID == attendance.ID)
                                                                    .Sum(s => s.PregnancyHours.GetDouble());

                                                                description += ProductGroupElement.TotalPregnancyHours.GetString().Translate() + "-" + totalPregnancyHours.GetString() + "; ";

                                                                UpdateElement(listElement, ProductGroupElement.TotalPregnancyHours.GetString(), totalPregnancyHours);
                                                            }

                                                            var plurality = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == employee.ID
                                                                && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID
                                                                && (s.RatePlurality.GetDouble() > 0 || (!string.IsNullOrEmpty(s.PluralityType)
                                                                && s.PluralityType == PluralityType.LineLeader.ToString()))).FirstOrDefault();

                                                            if (plurality != null)
                                                            {
                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.RatePlurality.GetString()))
                                                                {
                                                                    if (plurality.RatePlurality.GetDouble() > 0)
                                                                    {
                                                                        productGroupDetail.Rate = plurality.RatePlurality.GetDouble();
                                                                    }

                                                                    UpdateElement(listElement, ProductGroupElement.RatePlurality.GetString(), plurality.RatePlurality.GetDouble());
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.IsMain.GetString()))
                                                                {
                                                                    if (plurality.IsMain.HasValue && plurality.IsMain == true)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.IsMain.GetString(), 1);
                                                                    }
                                                                }

                                                                if (plurality.DateEffective.HasValue)
                                                                {
                                                                    var dateExpiry = toDate;

                                                                    if (plurality.DateExpiry.HasValue)
                                                                    {
                                                                        dateExpiry = plurality.DateExpiry.Value;
                                                                    }

                                                                    var listAttendanceItemByAtt = listAttendanceItem.Where(s => s.AttendanceDate.HasValue
                                                                        && s.AttendanceID.HasValue && s.AttendanceID == attendance.ID
                                                                        && s.AttendanceDate >= plurality.DateEffective && s.AttendanceDate <= dateExpiry).ToArray();

                                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.WorkHoursPluralityEmp.GetString()))
                                                                    {
                                                                        double totalLeaveHoursEmp = 0;

                                                                        Parallel.ForEach(listAttendanceItemByAtt, parallelOptions, (attendanceItemByAtt) =>
                                                                        {
                                                                            if (!string.IsNullOrEmpty(attendanceItemByAtt.LeaveTypeCode1) && attendanceItemByAtt.LeaveTypeCode1 == AppSettings.LeaveDayCode)
                                                                            {
                                                                                totalLeaveHoursEmp += attendanceItemByAtt.LeaveHours1.GetDouble();
                                                                            }

                                                                            if (!string.IsNullOrEmpty(attendanceItemByAtt.LeaveTypeCode2) && attendanceItemByAtt.LeaveTypeCode2 == AppSettings.LeaveDayCode)
                                                                            {
                                                                                totalLeaveHoursEmp += attendanceItemByAtt.LeaveHours2.GetDouble();
                                                                            }

                                                                            if (!string.IsNullOrEmpty(attendanceItemByAtt.LeaveTypeCode3) && attendanceItemByAtt.LeaveTypeCode3 == AppSettings.LeaveDayCode)
                                                                            {
                                                                                totalLeaveHoursEmp += attendanceItemByAtt.LeaveHours3.GetDouble();
                                                                            }
                                                                        });

                                                                        var listAttendanceItemByEmp = listAttendanceItem.Where(s => s.AttendanceID.HasValue && s.AttendanceID == attendance.ID
                                                                            && s.AttendanceDate.HasValue && s.AttendanceDate >= plurality.DateEffective && s.AttendanceDate <= dateExpiry).ToArray();

                                                                        workPaidHours = listAttendanceItemByEmp.Sum(s => s.WorkPaidHours.GetDouble())
                                                                                      - listAttendanceItemByEmp.Sum(s => s.PregnancyHours.GetDouble())
                                                                                      + totalLeaveHoursEmp;

                                                                        description += ProductGroupElement.WorkHoursPluralityEmp.GetString().Translate() + "-" + workPaidHours.GetString() + "; ";

                                                                        UpdateElement(listElement, ProductGroupElement.WorkHoursPluralityEmp.GetString(), workPaidHours);
                                                                    }

                                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.OvertimePluralityEmp.GetString()))
                                                                    {
                                                                        var overtimePluralityEmp = listAttendanceItemByAtt
                                                                            .Sum(s => (s.OvertimeHours1.GetDouble() * s.OvertimeRate1.GetDouble())
                                                                                    + (s.OvertimeHours2.GetDouble() * s.OvertimeRate2.GetDouble())
                                                                                    + (s.OvertimeHours3.GetDouble() * s.OvertimeRate3.GetDouble())
                                                                                    + (s.OvertimeHours4.GetDouble() * s.OvertimeRate4.GetDouble())
                                                                                    + (s.NightShiftHours * 0.3)
                                                                                    + (s.WeekendHours.GetDouble() * 1.3)
                                                                                    + (s.WeekendNightHours.GetDouble() * 1.3)
                                                                                    + (s.HolidayHours.GetDouble() * 1.3)
                                                                                    + (s.HolidayNightHours.GetDouble() * 1.3));

                                                                        description += ProductGroupElement.OvertimePluralityEmp.GetString().Translate() + "-" + overtimePluralityEmp.GetString() + "; ";

                                                                        UpdateElement(listElement, ProductGroupElement.OvertimePluralityEmp.GetString(), overtimePluralityEmp);
                                                                    }

                                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.TrainningTotalHours.GetString()))
                                                                    {
                                                                        var totalHours = listD10Attendance.Where(s => s.EmployeeID == employee.ID
                                                                            && s.DateClass >= plurality.DateEffective && s.DateClass <= dateExpiry)
                                                                            .Sum(s => s.TotalHours.GetDouble());

                                                                        UpdateElement(listElement, ProductGroupElement.TrainningTotalHours.GetString(), totalHours);
                                                                    }
                                                                }
                                                            }

                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.RatePluralityLessZero.GetString()))
                                                            {
                                                                var pluralitySmaller0 = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == employee.ID
                                                                    && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID
                                                                    && s.RatePlurality.GetDouble() <= 0 && (!string.IsNullOrEmpty(s.PluralityType)
                                                                    && s.PluralityType == PluralityType.Other.ToString())).Count();

                                                                UpdateElement(listElement, ProductGroupElement.RatePluralityLessZero.GetString(), pluralitySmaller0);
                                                            }

                                                            var isTrainingJob = listExtraValue.Where(d => d.ObjectID == employee.ID && d.ObjectName == ObjectNames.D04_Employee
                                                                && d.FieldName == AppConstants.IsTrainingJob).FirstOrDefault().TryGetValue<bool>();

                                                            if (isTrainingJob && employee.DateEmployment.HasValue && employee.DateEndProbation.HasValue
                                                                && employee.DateEmployment <= toDate && employee.DateEndProbation >= fromDate)
                                                            {
                                                                var listAttendanceItemByEmp = listAttendanceItem.Where(s => s.AttendanceDate.HasValue
                                                                    && s.AttendanceID.HasValue && s.AttendanceID == attendance.ID
                                                                    && s.AttendanceDate >= employee.DateEmployment && s.AttendanceDate <= employee.DateEndProbation).ToArray();

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.TrainningItemTotalHours.GetString()))
                                                                {
                                                                    var totalHours = listD10Attendance.Where(s => s.DateClass.HasValue
                                                                        && s.DateClass >= employee.DateEmployment && s.DateClass <= employee.DateEndProbation)
                                                                        .Sum(s => s.TotalHours.GetDouble());

                                                                    UpdateElement(listElement, ProductGroupElement.TrainningItemTotalHours.GetString(), totalHours);
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.WorkHoursTraining.GetString()))
                                                                {
                                                                    double totalLeaveHoursEmp = 0;

                                                                    Parallel.ForEach(listAttendanceItemByEmp, parallelOptions, (attendanceItemByAtt) =>
                                                                    {
                                                                        if (!string.IsNullOrEmpty(attendanceItemByAtt.LeaveTypeCode1) && attendanceItemByAtt.LeaveTypeCode1 == AppSettings.LeaveDayCode)
                                                                        {
                                                                            totalLeaveHoursEmp += attendanceItemByAtt.LeaveHours1.GetDouble();
                                                                        }

                                                                        if (!string.IsNullOrEmpty(attendanceItemByAtt.LeaveTypeCode2) && attendanceItemByAtt.LeaveTypeCode2 == AppSettings.LeaveDayCode)
                                                                        {
                                                                            totalLeaveHoursEmp += attendanceItemByAtt.LeaveHours2.GetDouble();
                                                                        }

                                                                        if (!string.IsNullOrEmpty(attendanceItemByAtt.LeaveTypeCode3) && attendanceItemByAtt.LeaveTypeCode3 == AppSettings.LeaveDayCode)
                                                                        {
                                                                            totalLeaveHoursEmp += attendanceItemByAtt.LeaveHours3.GetDouble();
                                                                        }
                                                                    });

                                                                    var workHoursTraining = listAttendanceItemByEmp.Sum(s => s.WorkPaidHours.GetDouble())
                                                                                          - listAttendanceItemByEmp.Sum(s => s.PregnancyHours.GetDouble())
                                                                                          + totalLeaveHoursEmp;

                                                                    description += ProductGroupElement.WorkHoursTraining.GetString().Translate() + "-" + workHoursTraining.GetString() + "; ";

                                                                    UpdateElement(listElement, ProductGroupElement.WorkHoursTraining.GetString(), workHoursTraining);
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.OvertimePluralityEmpTraining.GetString()))
                                                                {
                                                                    var overtimePluralityEmpTraining = listAttendanceItemByEmp
                                                                        .Sum(s => (s.OvertimeHours1.GetDouble() * s.OvertimeRate1.GetDouble())
                                                                                + (s.OvertimeHours2.GetDouble() * s.OvertimeRate2.GetDouble())
                                                                                + (s.OvertimeHours3.GetDouble() * s.OvertimeRate3.GetDouble())
                                                                                + (s.OvertimeHours4.GetDouble() * s.OvertimeRate4.GetDouble())
                                                                                + (s.NightShiftHours.GetDouble() * 0.3)
                                                                                + (s.WeekendHours.GetDouble() * 1.3)
                                                                                + (s.WeekendNightHours.GetDouble() * 1.3)
                                                                                + (s.HolidayHours.GetDouble() * 1.3)
                                                                                + (s.HolidayNightHours.GetDouble() * 1.3));

                                                                    description += ProductGroupElement.OvertimePluralityEmpTraining.GetString().Translate() + "-" + overtimePluralityEmpTraining.GetString() + "; ";

                                                                    UpdateElement(listElement, ProductGroupElement.OvertimePluralityEmpTraining.GetString(), overtimePluralityEmpTraining);
                                                                }
                                                            }

                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.WeekendHours.ToString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.WeekendHours.ToString(), attendance.WeekendHours.GetDouble());
                                                            }

                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.WeekendNightHours.ToString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.WeekendNightHours.ToString(), attendance.WeekendNightHours.GetDouble());
                                                            }

                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.HolidayHours.ToString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.HolidayHours.ToString(), attendance.HolidayHours.GetDouble());
                                                            }

                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.HolidayNightHours.ToString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.HolidayNightHours.ToString(), attendance.HolidayNightHours.GetDouble());
                                                            }
                                                        }

                                                        var listPluralityByEmp = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == employee.ID).ToArray();
                                                        if (listPluralityByEmp != null && listPluralityByEmp.Count() > 0)
                                                        {
                                                            foreach (var pluralityType in listPluralityType)
                                                            {
                                                                if (productGroupType.FormulaWorkDay.Contains(PayrollElement.CountLineManage.ToString()))
                                                                {
                                                                    var countPluralityType = listPluralityByEmp.Where(s => !string.IsNullOrEmpty(s.PluralityType)
                                                                        && s.PluralityType == pluralityType).Count();

                                                                    UpdateElement(listElement, PayrollElement.CountLineManage.ToString() + "_" + pluralityType, countPluralityType);
                                                                }
                                                            }
                                                        }

                                                        #region Xủ lý phần tử cho BWACO

                                                        if (productGroup.DateFrom.HasValue && productGroup.DateTo.HasValue)
                                                        {
                                                            var dicPayrollValue = new Dictionary<Guid, Dictionary<string, string>>();

                                                            for (DateTime date = productGroup.DateFrom.Value; date <= productGroup.DateTo.Value; date = date.AddMonths(1))
                                                            {
                                                                var payrollDetail = listDicPayrollDetail.Select(s => s.Value).ToArray().Where(s => s.Keys
                                                                    .Select(d => d.Keys.FirstOrDefault()).ToArray().Contains(employee.ID)
                                                                    && s.Keys.Select(d => d.Values.FirstOrDefault().Month).ToArray().Contains(date.Month))
                                                                    .Select(s => s.Values).FirstOrDefault();

                                                                if (payrollDetail != null)
                                                                {
                                                                    var payrollElement = payrollDetail.FirstOrDefault();
                                                                    if (payrollElement != null)
                                                                    {
                                                                        foreach (var item in payrollElement)
                                                                        {
                                                                            var dicElement = new Dictionary<string, string>();
                                                                            if (productGroupType.FormulaWorkDay.Contains(item.Key))
                                                                            {
                                                                                dicElement.Add(item.Key, item.Value);

                                                                                dicPayrollValue.Add(Guid.NewGuid(), dicElement);
                                                                            }
                                                                        }
                                                                    }
                                                                }
                                                            }

                                                            if (dicPayrollValue != null && dicPayrollValue.Count() > 0)
                                                            {
                                                                var elementValue = dicPayrollValue.Select(s => s.Value).GroupBy(s => s.Select(d => d.Key));

                                                                if (elementValue != null && elementValue.Count() > 0)
                                                                {
                                                                    foreach (var item in elementValue)
                                                                    {
                                                                        var value = item.Sum(s => s.Values.Sum(d => d.Decrypt().TryGetValue<double>()));

                                                                        UpdateElement(listElement, item.Key.FirstOrDefault().GetString(), value);
                                                                    }
                                                                }
                                                            }
                                                        }

                                                        #endregion

                                                        var formulaString = productGroupType.FormulaWorkDay.GetString();
                                                        formulaString = formulaString.Replace("[", "");
                                                        formulaString = formulaString.Replace("]", "");

                                                        var result = calcEngine.Evaluate(formulaString);
                                                        productGroupDetail.ConversedWorkHours = result.GetString().TryGetValue<double>();
                                                    }

                                                    productGroupDetail.Description = description;
                                                }

                                                lock (lockObject)
                                                {
                                                    listProductGroupDetail.Add(productGroupDetail);
                                                }
                                            }
                                        }
                                    }
                                });

                                #endregion

                            }
                        }

                        #endregion

                        #region Tính quỹ thưởng

                        var listTotalConversedWorkHours = listProductGroupDetail.GroupBy(s => s.ProductGroupID)
                           .Select(s => new
                           {
                               s.Key,
                               TotalConversedWorkHours = s.Sum(d => d.ConversedWorkHours.GetDouble())
                           }).ToArray();

                        var listProductGroupDetailEmpID = listProductGroupDetail.Select(s => s.EmployeeID).Distinct().ToArray();

                        int totalRowCount = listProductGroupDetailEmpID.Count();

                        foreach (var listSelectedEmployeeID in listProductGroupDetailEmpID.Chunk(pageSize))
                        {
                            using (DataAccessHelper helper = new DataAccessHelper())
                            {
                                #region Tải dữ liệu cho từng page phân trang

                                var listEmpKPI = helper.CreateQueryable<D11_EmpKPI>(Guid.Empty, s => s.DateFrom.HasValue && s.DateTo.HasValue
                                    && s.DateFrom <= payrollMonth && s.DateTo >= payrollMonth
                                    && s.EmployeeID.HasValue && listSelectedEmployeeID.Contains(s.EmployeeID.Value)
                                    && !string.IsNullOrEmpty(s.KPIType) && s.KPIType == KPIEmpType.KPIEmpTypeMonth.ToString())
                                    .Select(s => new
                                    {
                                        s.ID,
                                        s.EmployeeID,
                                        s.RatingID,
                                        s.C11_Rating.Point,
                                        s.FinalResult
                                    }).ToArray();

                                var productGroupDetailQueryable = helper.CreateQueryable<D07_ProductGroupDetail>(Guid.Empty, s =>
                                    s.EmployeeID.HasValue && listSelectedEmployeeID.Contains(s.EmployeeID.Value)
                                    && s.D07_ProductGroup != null && s.D07_ProductGroup.MonthYear.HasValue
                                    && s.D07_ProductGroup.MonthYear == payrollMonth && s.ProductGroupID.HasValue);

                                var listProductGroupDetailOther = productGroupDetailQueryable.Where(s =>
                                    listProductGroupOtherID.Contains(s.ProductGroupID.Value))
                                    .Select(s => new
                                    {
                                        s.ID,
                                        s.EmployeeID,
                                        s.ProductGroupID,
                                        s.AmoutSalary
                                    }).ToArray();

                                var listProductGroupDetailByEmp = listProductGroupDetail.Where(s => s.EmployeeID.HasValue
                                    && listSelectedEmployeeID.Contains(s.EmployeeID)).ToArray();

                                var listDicPayrollDetail = new Dictionary<Guid, Dictionary<Dictionary<Guid, DateTime>, Dictionary<string, string>>>();
                                if (dateStart.HasValue && dateEnd.HasValue)
                                {
                                    var listPayrollDetail = helper.CreateQueryable<D07_PayrollDetail>(Guid.Empty, s => s.D07_Payroll != null && s.D07_Payroll.PayrollMonth.HasValue
                                        && s.D07_Payroll.PayrollMonth >= dateStart && s.D07_Payroll.PayrollMonth <= dateEnd
                                        && s.D07_Payroll.EmployeeID.HasValue && listSelectedEmployeeID.Contains(s.D07_Payroll.EmployeeID.Value))
                                        .GroupBy(s => new { s.D07_Payroll.EmployeeID, s.D07_Payroll.PayrollMonth }).ToArray();

                                    Parallel.ForEach(listPayrollDetail, parallelOptions, (payrollDetailByYears) =>
                                    {
                                        var dicGroupEmp = new Dictionary<Dictionary<Guid, DateTime>, Dictionary<string, string>>();

                                        Parallel.ForEach(payrollDetailByYears, parallelOptions, (payrollDetail) =>
                                        {
                                            var dicValue = new Dictionary<string, string>();
                                            var dicKey = new Dictionary<Guid, DateTime>();

                                            Parallel.For(1, 200, parallelOptions, (int i) =>
                                            {
                                                if (!payrollDetail.GetPropertyValue(AppConstants.Element + i).IsNullOrEmpty()
                                                    && !dicValue.ContainsKey(payrollDetail.GetPropertyValue(AppConstants.Element + i).GetString()))
                                                {
                                                    lock (lockObject)
                                                    {
                                                        dicValue.Add(payrollDetail.GetPropertyValue(AppConstants.Element + i).GetString(),
                                                            payrollDetail.GetPropertyValue(AppConstants.Value + i).GetString());
                                                    }
                                                }
                                            });

                                            lock (lockObject)
                                            {
                                                dicKey.Add(payrollDetailByYears.Key.EmployeeID.Value, payrollDetailByYears.Key.PayrollMonth.Value);

                                                dicGroupEmp.Add(dicKey, dicValue);
                                            }
                                        });

                                        lock (lockObject)
                                        {
                                            listDicPayrollDetail.Add(Guid.NewGuid(), dicGroupEmp);
                                        }
                                    });
                                }

                                #endregion

                                foreach (var productGroupDetail in listProductGroupDetailByEmp)
                                {
                                    if (productGroupDetail.ProductGroupID.HasValue)
                                    {
                                        var productGroup = listProductGroup.Where(s => s.ID == productGroupDetail.ProductGroupID).FirstOrDefault();
                                        if (productGroup != null)
                                        {
                                            if (productGroup.ProductGroupTypeID.HasValue)
                                            {
                                                double salaryBudget = productGroup.SalaryBudget.GetString().Decrypt().TryGetValue<double>();
                                                double salaryBudget2 = productGroup.SalaryBudget2.GetString().Decrypt().TryGetValue<double>();
                                                var listElement = listDefaultElement.ToDictionary(d => d.Key, d => d.Value);
                                                RedCalcEngine calcEngine = new RedCalcEngine();
                                                calcEngine.Variables = listElement;

                                                var productGroupType = listProductGroupType.Where(s => s.ID == productGroup.ProductGroupTypeID).FirstOrDefault();
                                                if (productGroupType != null && !string.IsNullOrEmpty(productGroupType.FormulaAmount))
                                                {
                                                    if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.AmountProductTypeSalary.GetString()))
                                                    {
                                                        var amountProductTypeSalary = listProductGroupDetailOther.Where(s => s.EmployeeID.HasValue
                                                            && s.EmployeeID == productGroupDetail.EmployeeID)
                                                            .Sum(s => s.AmoutSalary.GetString().Decrypt().TryGetValue<double>());

                                                        UpdateElement(listElement, ProductGroupElement.AmountProductTypeSalary.GetString(), amountProductTypeSalary);
                                                    }

                                                    if (productGroupType.FormulaAmount.Contains(ProductGroupElement.PaidWorkDay.GetString()))
                                                    {
                                                        UpdateElement(listElement, ProductGroupElement.PaidWorkDay.GetString(), productGroupDetail.PaidWorkDays);
                                                    }

                                                    if (productGroupType.FormulaAmount.Contains(ProductGroupElement.PersonalRate.GetString()))
                                                    {
                                                        UpdateElement(listElement, ProductGroupElement.PersonalRate.GetString(), productGroupDetail.Rate.GetDouble());
                                                    }

                                                    if (productGroupType.FormulaAmount.Contains(ProductGroupElement.ConversedWorkHours.GetString()))
                                                    {
                                                        UpdateElement(listElement, ProductGroupElement.ConversedWorkHours.GetString(), productGroupDetail.ConversedWorkHours);
                                                    }

                                                    if (productGroupType.FormulaAmount.Contains(ProductGroupElement.TotalConversedWorkHours.GetString()))
                                                    {
                                                        var productGroupDetailGroup = listTotalConversedWorkHours.Where(s => s.Key == productGroup.ID).FirstOrDefault();
                                                        if (productGroupDetailGroup != null)
                                                        {
                                                            UpdateElement(listElement, ProductGroupElement.TotalConversedWorkHours.GetString(), productGroupDetailGroup.TotalConversedWorkHours);
                                                        }
                                                    }

                                                    if (productGroupType.FormulaAmount.Contains(ProductGroupElement.SalaryBudget.GetString()))
                                                    {
                                                        UpdateElement(listElement, ProductGroupElement.SalaryBudget.GetString(), salaryBudget);
                                                    }

                                                    if (productGroupType.FormulaAmount.Contains(ProductGroupElement.SalaryBudget2.GetString()))
                                                    {
                                                        UpdateElement(listElement, ProductGroupElement.SalaryBudget2.GetString(), salaryBudget2);
                                                    }

                                                    if (productGroupDetail.EmployeeID.HasValue)
                                                    {
                                                        var empKPI = listEmpKPI.Where(s => s.EmployeeID.HasValue && s.EmployeeID.Value == productGroupDetail.EmployeeID).FirstOrDefault();
                                                        if (empKPI != null)
                                                        {
                                                            if (productGroupType.FormulaAmount.Contains(ProductGroupElement.FinalResult.GetString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.FinalResult.GetString(), empKPI.FinalResult.GetDouble());
                                                            }

                                                            if (productGroupType.FormulaAmount.Contains(ProductGroupElement.Point.GetString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.Point.GetString(), empKPI.Point.GetDouble());
                                                            }
                                                        }

                                                        var plurality = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == productGroupDetail.EmployeeID
                                                            && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID
                                                            && (s.RatePlurality.GetDouble() > 0 || (!string.IsNullOrEmpty(s.PluralityType)
                                                            && s.PluralityType == PluralityType.LineLeader.ToString()))).FirstOrDefault();

                                                        if (plurality != null)
                                                        {
                                                            if (productGroupType.FormulaAmount.Contains(ProductGroupElement.RatePlurality.GetString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.RatePlurality.GetString(), plurality.RatePlurality.GetDouble());
                                                            }

                                                            if (productGroupType.FormulaAmount.Contains(ProductGroupElement.IsMain.GetString()))
                                                            {
                                                                if (plurality.IsMain.HasValue && plurality.IsMain == true)
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.IsMain.GetString(), 1);
                                                                }
                                                            }
                                                        }

                                                        if (productGroupType.FormulaAmount.Contains(ProductGroupElement.RatePluralityLessZero.GetString()))
                                                        {
                                                            var pluralitySmaller0 = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == productGroupDetail.EmployeeID
                                                                && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID
                                                                && s.RatePlurality.GetDouble() <= 0 && (!string.IsNullOrEmpty(s.PluralityType)
                                                                && s.PluralityType == PluralityType.Other.ToString())).Count();

                                                            UpdateElement(listElement, ProductGroupElement.RatePluralityLessZero.GetString(), pluralitySmaller0);
                                                        }

                                                        #region Xủ lý phần tử cho BWACO

                                                        if (productGroup.DateFrom.HasValue && productGroup.DateTo.HasValue)
                                                        {
                                                            var dicPayrollValue = new Dictionary<Guid, Dictionary<string, string>>();

                                                            for (DateTime date = productGroup.DateFrom.Value; date <= productGroup.DateTo.Value; date = date.AddMonths(1))
                                                            {
                                                                var payrollDetail = listDicPayrollDetail.Select(s => s.Value).ToArray().Where(s => s.Keys
                                                                    .Select(d => d.Keys.FirstOrDefault()).ToArray().Contains(productGroupDetail.EmployeeID.Value)
                                                                    && s.Keys.Select(d => d.Values.FirstOrDefault().Month).ToArray().Contains(date.Month))
                                                                    .Select(s => s.Values).FirstOrDefault();

                                                                if (payrollDetail != null)
                                                                {
                                                                    var payrollElement = payrollDetail.FirstOrDefault();
                                                                    if (payrollElement != null)
                                                                    {
                                                                        foreach (var item in payrollElement)
                                                                        {
                                                                            var dicElement = new Dictionary<string, string>();
                                                                            if (productGroupType.FormulaAmount.Contains(item.Key))
                                                                            {
                                                                                dicElement.Add(item.Key, item.Value);

                                                                                dicPayrollValue.Add(Guid.NewGuid(), dicElement);
                                                                            }
                                                                        }
                                                                    }
                                                                }
                                                            }

                                                            if (dicPayrollValue != null && dicPayrollValue.Count() > 0)
                                                            {
                                                                var elementValue = dicPayrollValue.Select(s => s.Value).GroupBy(s => s.Select(d => d.Key));

                                                                if (elementValue != null && elementValue.Count() > 0)
                                                                {
                                                                    foreach (var item in elementValue)
                                                                    {
                                                                        var value = item.Sum(s => s.Values.Sum(d => d.Decrypt().TryGetValue<double>()));

                                                                        UpdateElement(listElement, item.Key.FirstOrDefault().GetString(), value);
                                                                    }
                                                                }
                                                            }
                                                        }

                                                        #endregion
                                                    }

                                                    var formulaString = productGroupType.FormulaAmount.GetString();
                                                    formulaString = formulaString.Replace("[", "");
                                                    formulaString = formulaString.Replace("]", "");

                                                    var result = calcEngine.Evaluate(formulaString);
                                                    productGroupDetail.AmoutSalary = result.GetString().Encrypt();
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }

                        #endregion

                        #region Tính lại quỹ thưởng cho phòng ban có năng suất chung

                        var listProductDetailByProduct = new List<D07_ProductGroupDetail>();
                        var listProductGroupChange = new List<D07_ProductGroup>();

                        var listProductivityPublic = listPlurality.Where(s => !string.IsNullOrEmpty(s.ProductivityType)
                            && s.ProductivityType == ProductivityType.ProductivityTypePublic.ToString() && s.EmployeeID.HasValue).ToArray();

                        var listPluEmpID = listProductivityPublic.Select(s => s.EmployeeID).Distinct().ToArray();
                        if (listPluEmpID != null && listPluEmpID.Count() > 0)
                        {
                            var listProductGroupDetailNSC = new List<D07_ProductGroupDetail>();

                            var listPluralityOrgID = listPlurality.Where(s => s.OrgStructureID.HasValue
                                && s.EmployeeID.HasValue && listPluEmpID.Contains(s.EmployeeID)
                                && s.IsMain.GetBoolean() == true).Select(s => s.OrgStructureID).Distinct().ToArray();

                            foreach (var listSelectedEmployeeID in listProductGroupDetailEmpID.Chunk(pageSize))
                            {
                                var listProductGroupDetailByEmp = listProductGroupDetail.Where(s => s.EmployeeID.HasValue
                                    && listSelectedEmployeeID.Contains(s.EmployeeID)).ToArray();

                                if (listProductGroupDetailByEmp != null && listProductGroupDetailByEmp.Count() > 0)
                                {
                                    var listPublicProductGroupID = new List<Guid>();

                                    var listProductGroupDetailByPlu = listProductGroupDetailByEmp.Where(s => s.EmployeeID.HasValue
                                        && listPluEmpID.Contains(s.EmployeeID) && !string.IsNullOrEmpty(s.Status)
                                        && s.Status != ProductStatus.AddNew.ToString()).ToList();

                                    if (listProductGroupDetailByPlu != null && listProductGroupDetailByPlu.Count > 0)
                                    {
                                        var listPluProductGroupID = listProductGroupDetailByPlu.Where(s => s.ProductGroupID.HasValue)
                                            .Select(s => s.ProductGroupID).Distinct().ToList();

                                        if (listPluProductGroupID != null && listPluProductGroupID.Count() > 0)
                                        {
                                            listPublicProductGroupID.AddRange(listPluProductGroupID);
                                        }

                                        listProductGroupDetailNSC.AddRange(listProductGroupDetailByPlu);
                                    }

                                    if (listPluralityOrgID != null && listPluralityOrgID.Count() > 0)
                                    {
                                        var listPluProductGroupID = listProductGroup.Where(s => s.OrgStructureID.HasValue
                                            && listPluralityOrgID.Contains(s.OrgStructureID)).Select(s => s.ID).Distinct().ToList();

                                        if (listPluProductGroupID != null && listPluProductGroupID.Count > 0)
                                        {
                                            listPublicProductGroupID.AddRange(listPluProductGroupID);
                                        }
                                    }

                                    if (listPublicProductGroupID != null && listPublicProductGroupID.Count > 0)
                                    {
                                        var listProductGroupDetailByPro = listProductGroupDetail.Where(s => s.ProductGroupID.HasValue
                                            && listPublicProductGroupID.Distinct().Contains(s.ProductGroupID.Value)).ToList();

                                        if (listProductGroupDetailByPro != null && listProductGroupDetailByPro.Count > 0)
                                        {
                                            listProductDetailByProduct.AddRange(listProductGroupDetailByPro);
                                        }
                                    }
                                }
                            }

                            var listConversedWorkHours = listProductDetailByProduct.Where(s => s.EmployeeID.HasValue && s.ProductGroupID.HasValue)
                                .GroupBy(s => s.ProductGroupID)
                                .Select(s => new
                                {
                                    s.Key,
                                    TotalConversedWorkHours = s.Sum(d => d.ConversedWorkHours.GetDouble())
                                }).ToArray();

                            var listEmpIDByProduct = listProductDetailByProduct.Where(s => s.EmployeeID.HasValue)
                                .Select(s => s.EmployeeID).Distinct().ToArray();

                            foreach (var listSelectEmpID in listEmpIDByProduct.Chunk(pageSize))
                            {
                                using (DataAccessHelper helper = new DataAccessHelper())
                                {
                                    #region Tải dữ liệu cho từng page phân trang

                                    var listEmpKPI = helper.CreateQueryable<D11_EmpKPI>(Guid.Empty, s => s.DateFrom.HasValue && s.DateTo.HasValue
                                        && s.DateFrom <= payrollMonth && s.DateTo >= payrollMonth
                                        && s.EmployeeID.HasValue && listSelectEmpID.Contains(s.EmployeeID.Value)
                                        && !string.IsNullOrEmpty(s.KPIType) && s.KPIType == KPIEmpType.KPIEmpTypeMonth.ToString())
                                        .Select(s => new
                                        {
                                            s.ID,
                                            s.EmployeeID,
                                            s.RatingID,
                                            s.C11_Rating.Point,
                                            s.FinalResult
                                        }).ToArray();

                                    var listProductGroupDetailByEmp = listProductDetailByProduct.Where(s => s.EmployeeID.HasValue
                                        && listSelectEmpID.Contains(s.EmployeeID)).ToArray();

                                    var productGroupDetailQueryable = helper.CreateQueryable<D07_ProductGroupDetail>(Guid.Empty, s =>
                                        s.EmployeeID.HasValue && listSelectEmpID.Contains(s.EmployeeID.Value)
                                        && s.D07_ProductGroup != null && s.D07_ProductGroup.MonthYear.HasValue
                                        && s.D07_ProductGroup.MonthYear == payrollMonth && s.ProductGroupID.HasValue);

                                    var listProductGroupDetailOther = productGroupDetailQueryable.Where(s =>
                                        listProductGroupOtherID.Contains(s.ProductGroupID.Value))
                                        .Select(s => new
                                        {
                                            s.ID,
                                            s.EmployeeID,
                                            s.ProductGroupID,
                                            s.AmoutSalary
                                        }).ToArray();

                                    var listDicPayrollDetail = new Dictionary<Guid, Dictionary<Dictionary<Guid, DateTime>, Dictionary<string, string>>>();
                                    if (dateStart.HasValue && dateEnd.HasValue)
                                    {
                                        var listPayrollDetail = helper.CreateQueryable<D07_PayrollDetail>(Guid.Empty, s => s.D07_Payroll != null && s.D07_Payroll.PayrollMonth.HasValue
                                            && s.D07_Payroll.PayrollMonth >= dateStart && s.D07_Payroll.PayrollMonth <= dateEnd
                                            && s.D07_Payroll.EmployeeID.HasValue && listSelectEmpID.Contains(s.D07_Payroll.EmployeeID.Value))
                                            .GroupBy(s => new { s.D07_Payroll.EmployeeID, s.D07_Payroll.PayrollMonth }).ToArray();

                                        Parallel.ForEach(listPayrollDetail, parallelOptions, (payrollDetailByYears) =>
                                        {
                                            var dicGroupEmp = new Dictionary<Dictionary<Guid, DateTime>, Dictionary<string, string>>();

                                            Parallel.ForEach(payrollDetailByYears, parallelOptions, (payrollDetail) =>
                                            {
                                                var dicValue = new Dictionary<string, string>();
                                                var dicKey = new Dictionary<Guid, DateTime>();

                                                Parallel.For(1, 200, parallelOptions, (int i) =>
                                                {
                                                    if (!payrollDetail.GetPropertyValue(AppConstants.Element + i).IsNullOrEmpty()
                                                        && !dicValue.ContainsKey(payrollDetail.GetPropertyValue(AppConstants.Element + i).GetString()))
                                                    {
                                                        lock (lockObject)
                                                        {
                                                            dicValue.Add(payrollDetail.GetPropertyValue(AppConstants.Element + i).GetString(),
                                                                payrollDetail.GetPropertyValue(AppConstants.Value + i).GetString());
                                                        }
                                                    }
                                                });

                                                lock (lockObject)
                                                {
                                                    dicKey.Add(payrollDetailByYears.Key.EmployeeID.Value, payrollDetailByYears.Key.PayrollMonth.Value);

                                                    dicGroupEmp.Add(dicKey, dicValue);
                                                }
                                            });

                                            lock (lockObject)
                                            {
                                                listDicPayrollDetail.Add(Guid.NewGuid(), dicGroupEmp);
                                            }
                                        });
                                    }

                                    #endregion

                                    foreach (var productGroupDetail in listProductGroupDetailByEmp)
                                    {
                                        if (productGroupDetail.ProductGroupID.HasValue)
                                        {
                                            var productGroup = listProductGroup.Where(s => s.ID == productGroupDetail.ProductGroupID.Value).FirstOrDefault();
                                            if (productGroup != null && productGroup.OrgStructureID.HasValue)
                                            {
                                                if (!listProductivityPublic.Any(s => s.OrgStructureID.HasValue
                                                    && s.OrgStructureID == productGroup.OrgStructureID && s.EmployeeID == productGroupDetail.EmployeeID))
                                                {
                                                    if (productGroup.ProductGroupTypeID.HasValue)
                                                    {
                                                        double salaryBudget = productGroup.SalaryBudget.GetString().Decrypt().TryGetValue<double>();
                                                        double salaryBudget2 = productGroup.SalaryBudget2.GetString().Decrypt().TryGetValue<double>();
                                                        double salaryProductivity = 0;
                                                        double salaryProductivityOther = 0;

                                                        var listElement = listDefaultElement.ToDictionary(d => d.Key, d => d.Value);
                                                        RedCalcEngine calcEngine = new RedCalcEngine();
                                                        calcEngine.Variables = listElement;

                                                        var productGroupType = listProductGroupType.Where(s => s.ID == productGroup.ProductGroupTypeID).FirstOrDefault();
                                                        if (productGroupType != null && !string.IsNullOrEmpty(productGroupType.FormulaAmount))
                                                        {
                                                            if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.AmountProductTypeSalary.GetString()))
                                                            {
                                                                var amountProductTypeSalary = listProductGroupDetailOther.Where(s => s.EmployeeID.HasValue
                                                                    && s.EmployeeID == productGroupDetail.EmployeeID).Sum(s => s.AmoutSalary.GetString().Decrypt().TryGetValue<double>());

                                                                UpdateElement(listElement, ProductGroupElement.AmountProductTypeSalary.GetString(), amountProductTypeSalary);
                                                            }

                                                            if (productGroupType.FormulaAmount.Contains(ProductGroupElement.PaidWorkDay.GetString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.PaidWorkDay.GetString(), productGroupDetail.PaidWorkDays);
                                                            }

                                                            if (productGroupType.FormulaAmount.Contains(ProductGroupElement.PersonalRate.GetString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.PersonalRate.GetString(), productGroupDetail.Rate.GetDouble());
                                                            }

                                                            if (productGroupType.FormulaAmount.Contains(ProductGroupElement.ConversedWorkHours.GetString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.ConversedWorkHours.GetString(), productGroupDetail.ConversedWorkHours);
                                                            }

                                                            if (productGroupType.FormulaAmount.Contains(ProductGroupElement.TotalConversedWorkHours.GetString()))
                                                            {
                                                                var productGroupDetailGroup = listTotalConversedWorkHours.Where(s => s.Key == productGroup.ID).FirstOrDefault();
                                                                if (productGroupDetailGroup != null)
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.TotalConversedWorkHours.GetString(), productGroupDetailGroup.TotalConversedWorkHours);
                                                                }
                                                            }

                                                            if (productGroupType.FormulaAmount.Contains(ProductGroupElement.SalaryBudget.GetString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.SalaryBudget.GetString(), salaryBudget);
                                                            }

                                                            if (productGroupType.FormulaAmount.Contains(ProductGroupElement.SalaryBudget2.GetString()))
                                                            {
                                                                UpdateElement(listElement, ProductGroupElement.SalaryBudget2.GetString(), salaryBudget2);
                                                            }

                                                            if (productGroupType.FormulaAmount.Contains(ProductGroupElement.SalaryProductivity.GetString()))
                                                            {
                                                                var listEmpIDByProductGroup = listProductivityPublic.Where(s => s.OrgStructureID.HasValue
                                                                    && s.OrgStructureID == productGroup.OrgStructureID).Select(s => s.EmployeeID).ToArray();

                                                                if (listEmpIDByProductGroup != null && listEmpIDByProductGroup.Count() > 0)
                                                                {
                                                                    salaryProductivity = listProductGroupDetailNSC.Where(s => s.EmployeeID.HasValue && s.ProductGroupID.HasValue
                                                                        && listEmpIDByProductGroup.Contains(s.EmployeeID) && s.ProductGroupID == productGroup.ID)
                                                                        .Sum(s => s.AmoutSalary.GetString().Decrypt().TryGetValue<double>());

                                                                    UpdateElement(listElement, ProductGroupElement.SalaryProductivity.GetString(), salaryProductivity);
                                                                }
                                                            }

                                                            if (productGroupType.FormulaAmount.Contains(ProductGroupElement.SalaryProductivityOther.GetString()))
                                                            {
                                                                var listEmpIDByProductGroup = listPlurality.Where(s => s.OrgStructureID.HasValue
                                                                    && s.OrgStructureID == productGroup.OrgStructureID && s.IsMain.GetBoolean() == true
                                                                    && listPluEmpID.Contains(s.EmployeeID)).Select(s => s.EmployeeID).ToArray();

                                                                if (listEmpIDByProductGroup != null && listEmpIDByProductGroup.Count() > 0)
                                                                {
                                                                    salaryProductivityOther = listProductGroupDetailNSC.Where(s => s.EmployeeID.HasValue && s.ProductGroupID.HasValue
                                                                        && listEmpIDByProductGroup.Contains(s.EmployeeID) && s.ProductGroupID != productGroup.ID)
                                                                        .Sum(s => s.AmoutSalary.GetString().Decrypt().TryGetValue<double>());

                                                                    UpdateElement(listElement, ProductGroupElement.SalaryProductivityOther.GetString(), salaryProductivityOther);
                                                                }
                                                            }

                                                            var empKPI = listEmpKPI.Where(s => s.EmployeeID.HasValue && s.EmployeeID.Value == productGroupDetail.EmployeeID).FirstOrDefault();
                                                            if (empKPI != null)
                                                            {
                                                                if (productGroupType.FormulaAmount.Contains(ProductGroupElement.FinalResult.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.FinalResult.GetString(), empKPI.FinalResult.GetDouble());
                                                                }

                                                                if (productGroupType.FormulaAmount.Contains(ProductGroupElement.Point.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.Point.GetString(), empKPI.Point.GetDouble());
                                                                }
                                                            }

                                                            var plurality = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == productGroupDetail.EmployeeID
                                                                && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID
                                                                && (s.RatePlurality.GetDouble() > 0 || (!string.IsNullOrEmpty(s.PluralityType)
                                                                && s.PluralityType == PluralityType.LineLeader.ToString()))).FirstOrDefault();

                                                            if (plurality != null)
                                                            {
                                                                if (productGroupType.FormulaAmount.Contains(ProductGroupElement.RatePlurality.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.RatePlurality.GetString(), plurality.RatePlurality.GetDouble());
                                                                }

                                                                if (productGroupType.FormulaAmount.Contains(ProductGroupElement.IsMain.GetString()))
                                                                {
                                                                    if (plurality.IsMain.HasValue && plurality.IsMain == true)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.IsMain.GetString(), 1);
                                                                    }
                                                                }
                                                            }

                                                            if (productGroupType.FormulaAmount.Contains(ProductGroupElement.RatePluralityLessZero.GetString()))
                                                            {
                                                                var pluralitySmaller0 = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == productGroupDetail.EmployeeID
                                                                    && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID
                                                                    && s.RatePlurality.GetDouble() <= 0 && (!string.IsNullOrEmpty(s.PluralityType)
                                                                    && s.PluralityType == PluralityType.Other.ToString())).Count();

                                                                UpdateElement(listElement, ProductGroupElement.RatePluralityLessZero.GetString(), pluralitySmaller0);
                                                            }

                                                            #region Xủ lý phần tử cho BWACO

                                                            if (productGroup.DateFrom.HasValue && productGroup.DateTo.HasValue)
                                                            {
                                                                var dicPayrollValue = new Dictionary<Guid, Dictionary<string, string>>();

                                                                for (DateTime date = productGroup.DateFrom.Value; date <= productGroup.DateTo.Value; date = date.AddMonths(1))
                                                                {
                                                                    var payrollDetail = listDicPayrollDetail.Select(s => s.Value).ToArray().Where(s => s.Keys
                                                                        .Select(d => d.Keys.FirstOrDefault()).ToArray().Contains(productGroupDetail.EmployeeID.Value)
                                                                        && s.Keys.Select(d => d.Values.FirstOrDefault().Month).ToArray().Contains(date.Month))
                                                                        .Select(s => s.Values).FirstOrDefault();

                                                                    if (payrollDetail != null)
                                                                    {
                                                                        var payrollElement = payrollDetail.FirstOrDefault();
                                                                        if (payrollElement != null)
                                                                        {
                                                                            foreach (var item in payrollElement)
                                                                            {
                                                                                var dicElement = new Dictionary<string, string>();
                                                                                if (productGroupType.FormulaAmount.Contains(item.Key))
                                                                                {
                                                                                    dicElement.Add(item.Key, item.Value);

                                                                                    dicPayrollValue.Add(Guid.NewGuid(), dicElement);
                                                                                }
                                                                            }
                                                                        }
                                                                    }
                                                                }

                                                                if (dicPayrollValue != null && dicPayrollValue.Count() > 0)
                                                                {
                                                                    var elementValue = dicPayrollValue.Select(s => s.Value).GroupBy(s => s.Select(d => d.Key));

                                                                    if (elementValue != null && elementValue.Count() > 0)
                                                                    {
                                                                        foreach (var item in elementValue)
                                                                        {
                                                                            var value = item.Sum(s => s.Values.Sum(d => d.Decrypt().TryGetValue<double>()));

                                                                            UpdateElement(listElement, item.Key.FirstOrDefault().GetString(), value);
                                                                        }
                                                                    }
                                                                }
                                                            }

                                                            #endregion

                                                            var formulaString = productGroupType.FormulaAmount.GetString();
                                                            formulaString = formulaString.Replace("[", "");
                                                            formulaString = formulaString.Replace("]", "");

                                                            var result = calcEngine.Evaluate(formulaString);
                                                            productGroupDetail.AmoutSalary = result.GetString().Encrypt();

                                                            productGroup.SalaryProductivity = salaryProductivity.ToString().Encrypt();
                                                            productGroup.SalaryProductivityOther = salaryProductivityOther.ToString().Encrypt();
                                                        }
                                                    }

                                                    if (!listProductGroupChange.Any(s => s.ID == productGroup.ID))
                                                    {
                                                        listProductGroupChange.Add(productGroup);
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }

                        #endregion

                        #region Cập nhật dữ liệu quỹ thưởng cho nhân viên trong phòng ban

                        foreach (var listSelectedEmployeeID in listProductGroupDetailEmpID.Chunk(pageSize))
                        {
                            var listProductGroupDetailByEmp = listProductGroupDetail.Where(s => s.EmployeeID.HasValue
                                && listSelectedEmployeeID.Contains(s.EmployeeID)).ToArray();

                            Parallel.ForEach(listProductGroupDetailByEmp, parallelOptions, (productGroupDetail) =>
                            {
                                var productDetailByProduct = listProductDetailByProduct.Where(s => s.ID == productGroupDetail.ID).FirstOrDefault();
                                if (productDetailByProduct != null)
                                {
                                    productGroupDetail.AmoutSalary = productDetailByProduct.AmoutSalary;
                                }
                            });
                        }

                        #endregion

                        #region Tính quỹ thưởng 2

                        var listTotalAmoutSalary = listProductGroupDetail.GroupBy(s => s.ProductGroupID)
                            .Select(s => new
                            {
                                s.Key,
                                TotalConversedWorkHours = s.Sum(d => d.ConversedWorkHours.GetDouble()),
                                TotalAmoutSalary = s.Sum(d => d.AmoutSalary.Decrypt().TryGetValue<double>())
                            }).ToArray();

                        if (listProductGroupDetailEmpID != null && listProductGroupDetailEmpID.Count() > 0)
                        {
                            foreach (var listSelectedEmployeeID in listProductGroupDetailEmpID.Chunk(pageSize))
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

                                            var listProductGroupDetailByEmp = listProductGroupDetail.Where(s => s.EmployeeID.HasValue
                                                && listSelectedEmployeeID.Contains(s.EmployeeID)).ToArray();

                                            var listProductGroupDetailID = listProductGroupDetailByEmp.Where(s => !string.IsNullOrEmpty(s.Status)
                                                && (s.Status == ProductStatus.Manual.GetString()
                                                || s.Status == ProductStatus.AddNew.GetString())).Select(s => s.ID).ToArray();

                                            var listProductGroupDetailEdit = helper.CreateQueryable<D07_ProductGroupDetail>(Guid.Empty, s =>
                                                listProductGroupDetailID.Contains(s.ID)).ToArray();

                                            var productGroupDetailQueryable = helper.CreateQueryable<D07_ProductGroupDetail>(Guid.Empty, s =>
                                                s.EmployeeID.HasValue && listSelectedEmployeeID.Contains(s.EmployeeID.Value)
                                                && s.D07_ProductGroup != null && s.D07_ProductGroup.MonthYear.HasValue
                                                && s.D07_ProductGroup.MonthYear == payrollMonth && s.ProductGroupID.HasValue);

                                            var listProductGroupDetailOther = productGroupDetailQueryable.Where(s =>
                                                listProductGroupOtherID.Contains(s.ProductGroupID.Value))
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.ProductGroupID,
                                                    s.AmoutSalary
                                                }).ToArray();

                                            var listEmpKPI = helper.CreateQueryable<D11_EmpKPI>(Guid.Empty, s => s.DateFrom.HasValue && s.DateTo.HasValue
                                                && s.DateFrom <= payrollMonth && s.DateTo >= payrollMonth
                                                && s.EmployeeID.HasValue && listSelectedEmployeeID.Contains(s.EmployeeID.Value)
                                                && !string.IsNullOrEmpty(s.KPIType) && s.KPIType == KPIEmpType.KPIEmpTypeMonth.ToString())
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.RatingID,
                                                    s.C11_Rating.Point,
                                                    s.FinalResult
                                                }).ToArray();

                                            var listDicPayrollDetail = new Dictionary<Guid, Dictionary<Dictionary<Guid, DateTime>, Dictionary<string, string>>>();
                                            if (dateStart.HasValue && dateEnd.HasValue)
                                            {
                                                var listPayrollDetail = helper.CreateQueryable<D07_PayrollDetail>(Guid.Empty, s => s.D07_Payroll != null && s.D07_Payroll.PayrollMonth.HasValue
                                                    && s.D07_Payroll.PayrollMonth >= dateStart && s.D07_Payroll.PayrollMonth <= dateEnd
                                                    && s.D07_Payroll.EmployeeID.HasValue && listSelectedEmployeeID.Contains(s.D07_Payroll.EmployeeID.Value))
                                                    .GroupBy(s => new { s.D07_Payroll.EmployeeID, s.D07_Payroll.PayrollMonth }).ToArray();

                                                Parallel.ForEach(listPayrollDetail, parallelOptions, (payrollDetailByYears) =>
                                                {
                                                    var dicGroupEmp = new Dictionary<Dictionary<Guid, DateTime>, Dictionary<string, string>>();

                                                    Parallel.ForEach(payrollDetailByYears, parallelOptions, (payrollDetail) =>
                                                    {
                                                        var dicValue = new Dictionary<string, string>();
                                                        var dicKey = new Dictionary<Guid, DateTime>();

                                                        Parallel.For(1, 200, parallelOptions, (int i) =>
                                                        {
                                                            if (!payrollDetail.GetPropertyValue(AppConstants.Element + i).IsNullOrEmpty()
                                                                && !dicValue.ContainsKey(payrollDetail.GetPropertyValue(AppConstants.Element + i).GetString()))
                                                            {
                                                                lock (lockObject)
                                                                {
                                                                    dicValue.Add(payrollDetail.GetPropertyValue(AppConstants.Element + i).GetString(),
                                                                        payrollDetail.GetPropertyValue(AppConstants.Value + i).GetString());
                                                                }
                                                            }
                                                        });

                                                        lock (lockObject)
                                                        {
                                                            dicKey.Add(payrollDetailByYears.Key.EmployeeID.Value, payrollDetailByYears.Key.PayrollMonth.Value);

                                                            dicGroupEmp.Add(dicKey, dicValue);
                                                        }
                                                    });

                                                    lock (lockObject)
                                                    {
                                                        listDicPayrollDetail.Add(Guid.NewGuid(), dicGroupEmp);
                                                    }
                                                });
                                            }

                                            #endregion

                                            foreach (var productGroupDetail in listProductGroupDetailByEmp)
                                            {
                                                if (productGroupDetail.ProductGroupID.HasValue)
                                                {
                                                    var productGroup = listProductGroup.Where(s => s.ID == productGroupDetail.ProductGroupID).FirstOrDefault();
                                                    if (productGroup != null)
                                                    {
                                                        if (productGroup.ProductGroupTypeID.HasValue)
                                                        {
                                                            var listElement = listDefaultElement.ToDictionary(d => d.Key, d => d.Value);
                                                            RedCalcEngine calcEngine = new RedCalcEngine();
                                                            calcEngine.Variables = listElement;
                                                            double salaryBudget = productGroup.SalaryBudget.GetString().Decrypt().TryGetValue<double>();
                                                            double salaryBudget2 = productGroup.SalaryBudget2.GetString().Decrypt().TryGetValue<double>();

                                                            var productGroupType = listProductGroupType.Where(s => s.ID == productGroup.ProductGroupTypeID).FirstOrDefault();
                                                            if (productGroupType != null && !string.IsNullOrEmpty(productGroupType.FormulaAmount2))
                                                            {
                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.AmountProductTypeSalary.GetString()))
                                                                {
                                                                    var amountProductTypeSalary = listProductGroupDetailOther.Where(s => s.EmployeeID.HasValue
                                                                        && s.EmployeeID == productGroupDetail.EmployeeID).Sum(s => s.AmoutSalary.GetString().Decrypt().TryGetValue<double>());

                                                                    UpdateElement(listElement, ProductGroupElement.AmountProductTypeSalary.GetString(), amountProductTypeSalary);
                                                                }

                                                                if (productGroupType.FormulaAmount2.Contains(ProductGroupElement.PaidWorkDay.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.PaidWorkDay.GetString(), productGroupDetail.PaidWorkDays);
                                                                }

                                                                if (productGroupType.FormulaAmount2.Contains(ProductGroupElement.PersonalRate.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.PersonalRate.GetString(), productGroupDetail.Rate.GetDouble());
                                                                }

                                                                if (productGroupType.FormulaAmount2.Contains(ProductGroupElement.ConversedWorkHours.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.ConversedWorkHours.GetString(), productGroupDetail.ConversedWorkHours);
                                                                }

                                                                if (productGroupType.FormulaAmount2.Contains(ProductGroupElement.TotalConversedWorkHours.GetString()))
                                                                {
                                                                    var productGroupDetailGroup = listTotalAmoutSalary.Where(s => s.Key == productGroup.ID).FirstOrDefault();
                                                                    if (productGroupDetailGroup != null)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.TotalConversedWorkHours.GetString(), productGroupDetailGroup.TotalConversedWorkHours);
                                                                    }
                                                                }

                                                                if (productGroupType.FormulaAmount2.Contains(ProductGroupElement.TotalAmountSalary.GetString()))
                                                                {
                                                                    var productGroupDetailGroup = listTotalAmoutSalary.Where(s => s.Key == productGroup.ID).FirstOrDefault();
                                                                    if (productGroupDetailGroup != null)
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.TotalAmountSalary.GetString(), productGroupDetailGroup.TotalAmoutSalary);
                                                                    }
                                                                }

                                                                if (productGroupType.FormulaAmount2.Contains(ProductGroupElement.AmountSalary.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.AmountSalary.GetString(),
                                                                        productGroupDetail.AmoutSalary.Decrypt().TryGetValue<double>());
                                                                }

                                                                if (productGroupType.FormulaAmount2.Contains(ProductGroupElement.SalaryBudget.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.SalaryBudget.GetString(), salaryBudget);
                                                                }

                                                                if (productGroupType.FormulaAmount2.Contains(ProductGroupElement.SalaryBudget2.GetString()))
                                                                {
                                                                    UpdateElement(listElement, ProductGroupElement.SalaryBudget2.GetString(), salaryBudget2);
                                                                }

                                                                var plurality = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == productGroupDetail.EmployeeID
                                                                    && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID
                                                                    && (s.RatePlurality.GetDouble() > 0 || (!string.IsNullOrEmpty(s.PluralityType)
                                                                    && s.PluralityType == PluralityType.LineLeader.ToString()))).FirstOrDefault();

                                                                if (plurality != null)
                                                                {
                                                                    if (productGroupType.FormulaAmount2.Contains(ProductGroupElement.RatePlurality.GetString()))
                                                                    {
                                                                        UpdateElement(listElement, ProductGroupElement.RatePlurality.GetString(), plurality.RatePlurality.GetDouble());
                                                                    }

                                                                    if (productGroupType.FormulaAmount2.Contains(ProductGroupElement.IsMain.GetString()))
                                                                    {
                                                                        if (plurality.IsMain.HasValue && plurality.IsMain == true)
                                                                        {
                                                                            UpdateElement(listElement, ProductGroupElement.IsMain.GetString(), 1);
                                                                        }
                                                                    }
                                                                }

                                                                if (productGroupType.FormulaWorkDay.Contains(ProductGroupElement.RatePluralityLessZero.GetString()))
                                                                {
                                                                    var pluralitySmaller0 = listPlurality.Where(s => s.EmployeeID.HasValue && s.EmployeeID == productGroupDetail.EmployeeID
                                                                        && s.OrgStructureID.HasValue && s.OrgStructureID == productGroup.OrgStructureID
                                                                        && s.RatePlurality.GetDouble() <= 0 && (!string.IsNullOrEmpty(s.PluralityType)
                                                                        && s.PluralityType == PluralityType.Other.ToString())).Count();

                                                                    UpdateElement(listElement, ProductGroupElement.RatePluralityLessZero.GetString(), pluralitySmaller0);
                                                                }

                                                                #region Xủ lý phần tử cho BWACO

                                                                if (productGroup.DateFrom.HasValue && productGroup.DateTo.HasValue)
                                                                {
                                                                    var dicPayrollValue = new Dictionary<Guid, Dictionary<string, string>>();

                                                                    for (DateTime date = productGroup.DateFrom.Value; date <= productGroup.DateTo.Value; date = date.AddMonths(1))
                                                                    {
                                                                        var payrollDetail = listDicPayrollDetail.Select(s => s.Value).ToArray().Where(s => s.Keys
                                                                            .Select(d => d.Keys.FirstOrDefault()).ToArray().Contains(productGroupDetail.EmployeeID.Value)
                                                                            && s.Keys.Select(d => d.Values.FirstOrDefault().Month).ToArray().Contains(date.Month))
                                                                            .Select(s => s.Values).FirstOrDefault();

                                                                        if (payrollDetail != null)
                                                                        {
                                                                            var payrollElement = payrollDetail.FirstOrDefault();
                                                                            if (payrollElement != null)
                                                                            {
                                                                                foreach (var item in payrollElement)
                                                                                {
                                                                                    var dicElement = new Dictionary<string, string>();
                                                                                    if (productGroupType.FormulaAmount2.Contains(item.Key))
                                                                                    {
                                                                                        dicElement.Add(item.Key, item.Value);

                                                                                        dicPayrollValue.Add(Guid.NewGuid(), dicElement);
                                                                                    }
                                                                                }
                                                                            }
                                                                        }
                                                                    }

                                                                    if (dicPayrollValue != null && dicPayrollValue.Count() > 0)
                                                                    {
                                                                        var elementValue = dicPayrollValue.Select(s => s.Value).GroupBy(s => s.Select(d => d.Key));

                                                                        if (elementValue != null && elementValue.Count() > 0)
                                                                        {
                                                                            foreach (var item in elementValue)
                                                                            {
                                                                                var value = item.Sum(s => s.Values.Sum(d => d.Decrypt().TryGetValue<double>()));

                                                                                UpdateElement(listElement, item.Key.FirstOrDefault().GetString(), value);
                                                                            }
                                                                        }
                                                                    }
                                                                }

                                                                #endregion

                                                                var formulaString = productGroupType.FormulaAmount2.GetString();
                                                                formulaString = formulaString.Replace("[", "");
                                                                formulaString = formulaString.Replace("]", "");

                                                                var result = calcEngine.Evaluate(formulaString);
                                                                productGroupDetail.AmoutSalary2 = result.GetString().Encrypt();
                                                            }
                                                        }
                                                    }
                                                }

                                                var productGroupDetailEdit = listProductGroupDetailEdit.Where(s => s.ID == productGroupDetail.ID).FirstOrDefault();
                                                if (productGroupDetailEdit != null)
                                                {
                                                    productGroupDetailEdit.Rate = productGroupDetail.Rate;
                                                    productGroupDetailEdit.AmoutSalary = productGroupDetail.AmoutSalary;
                                                    productGroupDetailEdit.AmoutSalary2 = productGroupDetail.AmoutSalary2;
                                                    productGroupDetailEdit.ConversedWorkHours = productGroupDetail.ConversedWorkHours;
                                                    productGroupDetailEdit.PaidWorkDays = productGroupDetail.PaidWorkDays;
                                                    productGroupDetailEdit.Kpi = productGroupDetail.Kpi;
                                                }
                                                else
                                                {
                                                    if (!string.IsNullOrEmpty(productGroupDetail.AmoutSalary) && productGroupDetail.AmoutSalary.Decrypt().TryGetValue<double>() != 0)
                                                    {
                                                        lock (lockObject)
                                                        {
                                                            helper.AddObject(productGroupDetail);
                                                        }
                                                    }
                                                    else
                                                    {
                                                        if (!string.IsNullOrEmpty(productGroupDetail.AmoutSalary2) && productGroupDetail.AmoutSalary2.Decrypt().TryGetValue<double>() != 0)
                                                        {
                                                            lock (lockObject)
                                                            {
                                                                helper.AddObject(productGroupDetail);
                                                            }
                                                        }
                                                    }
                                                }
                                            }

                                            #region Lưu dữ liệu lương của từng page phân trang

                                            processedRowCount += listSelectedEmployeeID.Count();
                                            processInfo.TimeEnd = helper.CurrentDate();//last modified
                                            var percent = (decimal)processedRowCount / totalRowCount;
                                            processInfo.ProcessPercent = (int)(percent * 100);

                                            processInfo.ProcessResult = processedRowCount.ToString();
                                            processInfo.ProcessResult += "/" + totalRowCount.ToString();

                                            if (processInfo.ProcessPercent == 100)
                                            {
                                                var listProductGroupIDEdit = listProductGroupChange.Select(s => s.ID).Distinct().ToArray();
                                                listProductGroup = listProductGroup.Where(s => listProductGroupIDEdit.Contains(s.ID)).ToArray();

                                                foreach (var item in listProductGroup)
                                                {
                                                    var productGroupEdit = listProductGroupChange.Where(s => s.ID == item.ID).FirstOrDefault();
                                                    if (productGroupEdit != null)
                                                    {
                                                        item.SalaryProductivity = productGroupEdit.SalaryProductivity;
                                                        item.SalaryProductivityOther = productGroupEdit.SalaryProductivityOther;
                                                    }
                                                }

                                                processInfo.Status = ProcessStatus.Completed.ToString();
                                            }

                                            var submitStatus = SubmitStatus.Failed;

                                            if (isLocked)
                                            {
                                                submitStatus = SubmitStatus.Locked;
                                            }
                                            else
                                            {
                                                submitStatus = helper.SaveChanges(userID, 2000);
                                                var lastSaveChanges = helper.LastSaveChanges;
                                            }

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
                            processedRowCount += listProductGroupDetailEmpID.Count();
                            processInfo.TimeEnd = processHelper.CurrentDate();//last modified
                            processInfo.ProcessResult += "0/" + totalRowCount.ToString();
                            processInfo.Status = ProcessStatus.Completed.ToString();
                            var submitStatus = processHelper.SaveChanges(userID);
                        }

                        #endregion

                    }
                    catch (Exception ex)
                    {
                        processInfo.ProcessPercent = 100;
                        processInfo.TimeEnd = processHelper.CurrentDate();
                        processInfo.Status = ProcessStatus.Error.ToString();
                        processInfo.ProcessError = ex.GetExceptionMessage();
                        var submitStatus = processHelper.SaveChanges(userID);
                        throw;
                    }
                }
            }
        }

        private Dictionary<string, object> CreateDefaultElements(string[] listLeaveTypeCode,
            string[] listOvertimeTypeCode, string[] listPluralityType)
        {
            var listElement = new Dictionary<string, object>();

            UpdateElement(listElement, ProductGroupElement.PaidWorkDay.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.PersonalRate.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.SalaryBudget.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.ConversedWorkHours.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.TotalConversedWorkHours.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.FinalResult.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.Point.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.AmountSalary.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.GSDSubOrg.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.GSDInLineEmp.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.GSDInLineEmpV2.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.TotalWorkPaidHoursInOrg.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.WorkHoursPluralityEmp.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.OvertimePluralityEmp.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.WorkHoursTraining.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.OvertimePluralityEmpTraining.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.RatePlurality.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.IsMain.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.TotalAmountSalary.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.SalaryBudget2.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.TotalPregnancyHours.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.TrainningTotalHours.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.TrainningItemTotalHours.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.SalaryProductivity.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.SalaryProductivityOther.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.EmpLevelBonusRate.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.EmpLevelCode.GetString(), string.Empty);
            UpdateElement(listElement, ProductGroupElement.LaborFormBonusRate.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.JobTitleBonusRate.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.AmountProductTypeSalary.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.EmployeeTypeBonusRate.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.JobTitleCode.GetString(), string.Empty);
            UpdateElement(listElement, ProductGroupElement.IsProbation.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.WeekendHours.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.WeekendNightHours.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.HolidayHours.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.HolidayNightHours.GetString(), 0);
            UpdateElement(listElement, ProductGroupElement.RatePluralityLessZero.GetString(), 0);
            if (listLeaveTypeCode != null)
            {
                foreach (var leaveTypeCode in listLeaveTypeCode)
                {
                    UpdateElement(listElement, ProductGroupElement.LeaveHours.GetString() + "_" + leaveTypeCode, 0);
                }
            }

            if (listOvertimeTypeCode != null)
            {
                foreach (var overtimeTypeCode in listOvertimeTypeCode)
                {
                    UpdateElement(listElement, ProductGroupElement.OvertimeHours.GetString() + "_" + overtimeTypeCode, 0);
                }
            }

            if (listPluralityType != null)
            {
                foreach (var pluralityType in listPluralityType)
                {
                    UpdateElement(listElement, ProductGroupElement.CountLineManage.GetString() + "_" + pluralityType, 0);
                }
            }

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

        #endregion

    }
}
