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
using RedExpress.Helper.Errors;
using Ems.Hris.Util;
using Ems.Hris.M02;
using RedExpress.Helper.Linq;
using RedExpress.CalcEngine;
using System.Diagnostics;

namespace Ems.Hris.M07
{
    public class D07_ProductAnalysisService : ModelService
    {
        #region Properties

        #endregion

        #region Constructors

        public D07_ProductAnalysisService()
        {
            EntityType = typeof(D07_ProductAnalysis);
            ModelType = typeof(D07_ProductAnalysisModel);
            DeletionMode = DeletionMode.MarkDelete;
        }

        #endregion

        #region Operations

        public override IList GetList(PageDataInfo pageInfo)
        {
            using (DataAccessHelper helper = new DataAccessHelper())
            {
                AddParentSelectionField(helper, pageInfo, D04_Employee.FieldNames.EmployeeName,
                    D07_ProductAnalysisModel.FieldNames.EmployeeName, D07_ProductAnalysis.FieldNames.EmployeeID);

                AddParentSelectionField(helper, pageInfo, D04_Employee.FieldNames.Code,
                    D07_ProductAnalysisModel.FieldNames.EmployeeCode, D07_ProductAnalysis.FieldNames.EmployeeID);

                AddParentSelectionField(helper, pageInfo, D03_OrgStructure.FieldNames.OrgStructureName,
                    D07_ProductAnalysisModel.FieldNames.OrgStructureName, D07_ProductAnalysis.FieldNames.OrgStructureID);

                AddParentSelectionField(helper, pageInfo, D03_OrgStructure.FieldNames.Code,
                   D07_ProductAnalysisModel.FieldNames.OrgStructureCode, D07_ProductAnalysis.FieldNames.OrgStructureID);

                AddParentSelectionField(helper, pageInfo, C04_JobTitle.FieldNames.JobTitleName,
                    D07_ProductAnalysisModel.FieldNames.JobTitleName, D07_ProductAnalysis.FieldNames.WorkHistoryID,
                    D04_WorkHistory.FieldNames.JobTitleID);

                AddParentSelectionField(helper, pageInfo, D03_OrgStructure.FieldNames.OrgStructureName,
                    D07_ProductAnalysisModel.FieldNames.HistoryOrgName, D07_ProductAnalysis.FieldNames.WorkHistoryID,
                    D04_WorkHistory.FieldNames.OrgStructureID);

                AddParentSelectionField(helper, pageInfo, D03_OrgStructure.FieldNames.Code,
                    D07_ProductAnalysisModel.FieldNames.HisOrgStructureCode, D07_ProductAnalysis.FieldNames.WorkHistoryID,
                    D04_WorkHistory.FieldNames.OrgStructureID);


                if (pageInfo != null && pageInfo.FilterFields != null)
                {
                    var filterPayrollMonth = pageInfo.FilterFields.Where(s => s.Name == D07_ProductAnalysisModel.FieldNames.PayrollMonth).FirstOrDefault();
                    if (filterPayrollMonth != null && filterPayrollMonth.FilterValue1 != null)
                    {
                        var payrollMonth = filterPayrollMonth.FilterValue1.TryGetValue<DateTime>();
                        payrollMonth = payrollMonth.AddDays(1 - payrollMonth.Day);
                        filterPayrollMonth.FilterValue1 = payrollMonth;
                    }
                }
            }

            return base.GetList(pageInfo);
        }

        #endregion

        #region CalculateProductAnalysis

        public void ProductAnalysisCalculation(Guid userID, DateTime payrollMonth,
            Guid[] listOrgStructureID, Guid[] listEmployeeID, Guid processID)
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
                    processID, OtherResource.D07_ProductPersonalTable.ToString());

                #endregion

                if (processInfo != null && processInfo.Status == ProcessStatus.Processing.ToString())
                {
                    try
                    {
                        #region Khởi tạo dữ liệu

                        var listAllEmployeeID = listEmployeeID;

                        object lockObject = new object();//Chạy Parallel không bị xung đột
                        payrollMonth = payrollMonth.Date.AddDays(1 - payrollMonth.Day);
                        DateTime fromDate = payrollMonth.Date;//Đầu tháng, cuối tháng
                        DateTime toDate = fromDate.AddMonths(1).AddSeconds(-1);
                        DateTime midMonth = new DateTime(toDate.Year, toDate.Month, 15); //Ngày 15 giữa tháng
                        var listProductAnalysis = new List<D07_ProductAnalysis>();

                        if (listEmployeeID == null || listEmployeeID.Count() == 0)
                        {
                            var employeeQueryable = processHelper.CreateQueryable<D07_ProductPersonal>(userID, d =>
                                d.WorkDate.HasValue && d.WorkDate >= fromDate && d.WorkDate <= toDate
                                && d.EmployeeID.HasValue && d.D04_Employee.IsDelete != true && (!d.D04_Employee.DateQuit.HasValue
                                || d.D04_Employee.DateQuit >= payrollMonth));

                            if (listOrgStructureID != null && listOrgStructureID.Count() > 0)
                            {
                                employeeQueryable = employeeQueryable.Where(d => d.D04_Employee.OrgStructureID.HasValue
                                    && listOrgStructureID.Contains(d.D04_Employee.OrgStructureID.Value));
                            }

                            listAllEmployeeID = employeeQueryable.Select(d => d.EmployeeID.Value).Distinct().ToArray();
                        }

                        int totalRowCount = listAllEmployeeID.Count();
                        int processedRowCount = 0;
                        int pageSize = 100;

                        if (AppSettings.PayrollPageSize > 0)
                        {
                            pageSize = AppSettings.ProductPersonalPageSize;
                        }

                        //Khai báo cấu hình chạy song song
                        var parallelOptions = new ParallelOptions
                        {
                            //Nếu cần debug thì tạm set về 1
                            MaxDegreeOfParallelism = -1
                        };

                        var dateFrom6Month = fromDate.AddMonths(-6);

                        var listHoliday = processHelper.CreateQueryable<D06_Holiday>(Guid.Empty, s => s.HolidayDate.HasValue
                            && s.HolidayDate >= dateFrom6Month && s.HolidayDate <= toDate
                            && s.C03_Country != null && s.C03_Country.Code == AppSettings.CountryCode)
                            .Select(s => new
                            {
                                s.ID,
                                s.Code,
                                CountryCode = s.C03_Country.Code,
                                s.HolidayDate
                            }).ToArray();

                        var listPlurality = processHelper.CreateQueryable<D04_Plurality>(Guid.Empty, s =>
                            s.DateEffective.HasValue && s.DateEffective <= toDate
                            && (!s.DateExpiry.HasValue || (s.DateExpiry.HasValue && s.DateExpiry >= fromDate)))
                            .Select(s => new
                            {
                                s.ID,
                                s.OrgStructureID,
                                s.RatePlurality,
                                s.PluralityType
                            }).ToArray();

                        var listDefaultElement = CreateDefaultElements();
                        #endregion

                        foreach (var listSelectedEmployeeID in listAllEmployeeID.Chunk(pageSize))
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

                                        var listEmployee = helper.CreateQueryable<D04_Employee>(userID, d => listSelectedEmployeeID.Contains(d.ID))
                                            .Select(s => new
                                            {
                                                s.ID,
                                                s.DateEmployment
                                            }).ToArray();

                                        var listWorkHistory = helper.CreateQueryable<D04_WorkHistory>(Guid.Empty, s => s.DateEffective <= toDate
                                            && s.EmployeeID.HasValue && listSelectedEmployeeID.Contains(s.EmployeeID.Value)).GroupBy(s => s.EmployeeID)
                                            .Select(s => s.OrderByDescending(p => p.DateEffective).FirstOrDefault()).Select(s => new
                                            {
                                                s.ID,
                                                s.EmployeeID,
                                                s.DateEffective,
                                                s.PositionID,
                                                s.JobTitleID,
                                                s.OrgStructureID,
                                                OrgStructureCode = s.D03_OrgStructure.Code,
                                                JobTitleCode = s.C04_JobTitle.Code
                                            }).ToList();

                                        var listAttendance = helper.CreateQueryable<D06_Attendance>(Guid.Empty, s => s.AttendanceMonth.HasValue
                                            && s.AttendanceMonth == payrollMonth && s.EmployeeID.HasValue
                                            && listSelectedEmployeeID.Contains(s.EmployeeID.Value))
                                            .Select(s => new
                                            {
                                                s.ID,
                                                s.EmployeeID,
                                                s.WorkHistoryID,
                                                s.D04_WorkHistory.OrgStructureID,
                                                s.PaidWorkDay,
                                                LeaveTypeCode1 = s.C06_LeaveType.Code,
                                                LeaveTypeCode2 = s.C06_LeaveType1.Code,
                                                LeaveTypeCode3 = s.C06_LeaveType2.Code,
                                                LeaveTypeCode4 = s.C06_LeaveType3.Code,
                                                LeaveTypeCode5 = s.C06_LeaveType4.Code,
                                                LeaveTypeCode6 = s.C06_LeaveType5.Code,
                                                LeaveType1 = s.C06_LeaveType.LeaveType,
                                                LeaveType2 = s.C06_LeaveType1.LeaveType,
                                                LeaveType3 = s.C06_LeaveType2.LeaveType,
                                                LeaveType4 = s.C06_LeaveType3.LeaveType,
                                                LeaveType5 = s.C06_LeaveType4.LeaveType,
                                                LeaveType6 = s.C06_LeaveType5.LeaveType,
                                                s.LeaveHours1,
                                                s.LeaveHours2,
                                                s.LeaveHours3,
                                                s.LeaveHours4,
                                                s.LeaveHours5,
                                                s.LeaveHours6,
                                                s.NightShiftHours,
                                                s.OvertimeHours1,
                                                s.OvertimeHours2,
                                                s.OvertimeHours3,
                                                s.OvertimeHours4,
                                                s.OvertimeHours5,
                                                s.OvertimeHours6,
                                                s.OvertimeHours7,
                                                s.OvertimeHours8
                                            }).ToArray();

                                        var listAttendanceID = listAttendance.Select(s => s.ID).ToArray();
                                        var listAttendanceItem = helper.CreateQueryable<D06_AttendanceItem>(Guid.Empty, s => s.AttendanceID.HasValue
                                            && listAttendanceID.Contains(s.AttendanceID.Value))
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
                                                s.OvertimeHours1,
                                                s.OvertimeHours2,
                                                s.OvertimeHours3,
                                                s.OvertimeHours4,
                                                s.PregnancyHours
                                            }).ToArray();

                                        var listProductPersonal = helper.CreateQueryable<D07_ProductPersonal>(Guid.Empty, s => s.WorkDate.HasValue
                                            && s.WorkDate >= fromDate && s.WorkDate <= toDate
                                            && s.EmployeeID.HasValue && listSelectedEmployeeID.Contains(s.EmployeeID.Value)).ToArray();

                                        var listProcedure = helper.CreateQueryable<C07_Procedure>(Guid.Empty, s =>
                                            s.DateEffective.HasValue && s.DateEffective <= toDate && s.ProductID.HasValue)
                                            .Select(s => new
                                            {
                                                s.ID,
                                                s.ProductID,
                                                s.OperationID,
                                                s.UnitPrice,
                                                s.DateEffective,
                                                s.BonusPlan,
                                                s.FormularPrice,
                                                s.FormularAmount1
                                            }).ToArray();

                                        var listProductBonusRate = helper.CreateQueryable<D07_ProductBonusRate>(Guid.Empty, s =>
                                            s.DateEffective.HasValue && s.DateEffective <= toDate
                                            && s.ProductID.HasValue && s.OrgStructureID.HasValue && s.RevisionNo.HasValue)
                                            .Select(s => new
                                            {
                                                s.ID,
                                                s.ProductID,
                                                s.RevisionNo,
                                                s.OrgStructureID,
                                                s.DateEffective,
                                                s.BonusPlan,
                                                s.BonusSupport,
                                                s.BonusLineLeader,
                                                s.BonusSupervisor,
                                                s.BonusManager
                                            }).ToArray();

                                        var listD10Attendance = helper.CreateQueryable<D10_Attendance>(Guid.Empty, s => s.EmployeeID.HasValue
                                            && listSelectedEmployeeID.Contains(s.EmployeeID.Value) && s.DateClass.HasValue && s.DateClass >= fromDate && s.DateClass <= toDate)
                                            .Select(s => new
                                            {
                                                s.ID,
                                                s.EmployeeID,
                                                s.TotalHours,
                                                s.DateClass
                                            }).ToArray();

                                        var listEfficiency = helper.CreateQueryable<D07_Efficiency>(Guid.Empty, s => s.DateFrom.HasValue && s.DateTo.HasValue
                                            && s.DateFrom <= payrollMonth && s.DateTo >= payrollMonth).ToArray();

                                        var productAnalysisQueryable = helper.CreateQueryable<D07_ProductAnalysis>(Guid.Empty, s => s.PayrollMonth.HasValue
                                            && s.PayrollMonth == payrollMonth && s.AnalysisType != ProductAnalysisType.Department.ToString()
                                            && s.EmployeeID.HasValue && listSelectedEmployeeID.Contains(s.EmployeeID.Value));

                                        var deletedCountproductAnalysis = helper.DeleteObject(productAnalysisQueryable);

                                        #endregion

                                        #region Tổng hợp lương sản phẩm cho từng page phân trang

                                        #region Tính sản phẩm cá nhân

                                        Parallel.ForEach(listProductPersonal, parallelOptions, (productPersonal) =>
                                        {
                                            productPersonal.BonusPlan = null;
                                            productPersonal.Amount1 = null;
                                            productPersonal.Amount2 = null;
                                            productPersonal.Amount3 = null;
                                            productPersonal.Amount4 = null;
                                            productPersonal.Amount5 = null;
                                            productPersonal.Amount6 = null;
                                            productPersonal.Amount7 = null;
                                            productPersonal.Amount8 = null;

                                            if (productPersonal.EmployeeID.HasValue)
                                            {
                                                var workHistory = listWorkHistory.Where(s => s.EmployeeID.HasValue && s.EmployeeID == productPersonal.EmployeeID).FirstOrDefault();
                                                if (workHistory != null)
                                                {
                                                    productPersonal.WorkHistoryID = workHistory.ID;

                                                    if (productPersonal.ProductID.HasValue)
                                                    {
                                                        if (productPersonal.OperationID.HasValue)
                                                        {
                                                            var procedure = listProcedure.Where(s => s.ProductID.HasValue && s.ProductID == productPersonal.ProductID
                                                                && s.OperationID.HasValue && s.OperationID == productPersonal.OperationID)
                                                                .OrderByDescending(s => s.DateEffective).FirstOrDefault();

                                                            if (procedure != null)
                                                            {
                                                                var listElement = listDefaultElement.ToDictionary(d => d.Key, d => d.Value);
                                                                RedCalcEngine calcEngine = new RedCalcEngine();
                                                                calcEngine.Variables = listElement;
                                                                double productPrice = 0;

                                                                if (!string.IsNullOrEmpty(procedure.FormularPrice))
                                                                {
                                                                    if (procedure.FormularPrice.Contains(ProductPersonalElement.TotalQuality.GetString()))
                                                                    {
                                                                        var totalQuality = listProductPersonal.Where(s => s.ProductID.HasValue && s.ProductID == productPersonal.ProductID
                                                                            && s.EmployeeID.HasValue && s.EmployeeID == productPersonal.EmployeeID).Sum(s => s.Quantity.GetDouble());

                                                                        UpdateElement(listElement, ProductPersonalElement.TotalQuality.ToString(), totalQuality);
                                                                    }

                                                                    var formulaString = procedure.FormularPrice.GetString();
                                                                    formulaString = formulaString.Replace("[", "");
                                                                    formulaString = formulaString.Replace("]", "");

                                                                    productPrice = calcEngine.Evaluate(formulaString).GetString().TryGetValue<double>();
                                                                }

                                                                if (!string.IsNullOrEmpty(procedure.FormularAmount1))
                                                                {
                                                                    if (procedure.FormularAmount1.Contains(ProductPersonalElement.ProductPrice.GetString()))
                                                                    {
                                                                        UpdateElement(listElement, ProductPersonalElement.ProductPrice.ToString(), productPrice);
                                                                    }

                                                                    if (procedure.FormularAmount1.Contains(ProductPersonalElement.Quality.GetString()))
                                                                    {
                                                                        UpdateElement(listElement, ProductPersonalElement.Quality.ToString(), productPersonal.Quantity.GetDouble());
                                                                    }

                                                                    var formulaString = procedure.FormularAmount1.GetString();
                                                                    formulaString = formulaString.Replace("[", "");
                                                                    formulaString = formulaString.Replace("]", "");

                                                                    productPersonal.Amount1 = calcEngine.Evaluate(formulaString).GetString().TryGetValue<double>();
                                                                }
                                                                else
                                                                {
                                                                    productPersonal.Amount1 = procedure.UnitPrice.GetDouble();
                                                                }

                                                                if (procedure.BonusPlan.HasValue)
                                                                {
                                                                    productPersonal.BonusPlan = procedure.BonusPlan;
                                                                }
                                                            }
                                                        }
                                                        else
                                                        {
                                                            var procedure = listProcedure.Where(s => s.ProductID.HasValue && s.ProductID == productPersonal.ProductID).FirstOrDefault();
                                                            if (procedure != null)
                                                            {
                                                                var listElement = listDefaultElement.ToDictionary(d => d.Key, d => d.Value);
                                                                RedCalcEngine calcEngine = new RedCalcEngine();
                                                                calcEngine.Variables = listElement;
                                                                double productPrice = 0;

                                                                if (!string.IsNullOrEmpty(procedure.FormularPrice))
                                                                {
                                                                    if (procedure.FormularPrice.Contains(ProductPersonalElement.TotalQuality.GetString()))
                                                                    {
                                                                        var totalQuality = listProductPersonal.Where(s => s.ProductID.HasValue && s.ProductID == productPersonal.ProductID
                                                                            && s.EmployeeID.HasValue && s.EmployeeID == productPersonal.EmployeeID).Sum(s => s.Quantity.GetDouble());

                                                                        UpdateElement(listElement, ProductPersonalElement.TotalQuality.ToString(), totalQuality);
                                                                    }

                                                                    var formulaString = procedure.FormularPrice.GetString();
                                                                    formulaString = formulaString.Replace("[", "");
                                                                    formulaString = formulaString.Replace("]", "");

                                                                    productPrice = calcEngine.Evaluate(formulaString).GetString().TryGetValue<double>();
                                                                }

                                                                if (!string.IsNullOrEmpty(procedure.FormularAmount1))
                                                                {
                                                                    if (procedure.FormularAmount1.Contains(ProductPersonalElement.ProductPrice.GetString()))
                                                                    {
                                                                        UpdateElement(listElement, ProductPersonalElement.ProductPrice.ToString(), productPrice);
                                                                    }

                                                                    if (procedure.FormularAmount1.Contains(ProductPersonalElement.Quality.GetString()))
                                                                    {
                                                                        UpdateElement(listElement, ProductPersonalElement.Quality.ToString(), productPersonal.Quantity.GetDouble());
                                                                    }

                                                                    var formulaString = procedure.FormularAmount1.GetString();
                                                                    formulaString = formulaString.Replace("[", "");
                                                                    formulaString = formulaString.Replace("]", "");

                                                                    productPersonal.Amount1 = calcEngine.Evaluate(formulaString).GetString().TryGetValue<double>();
                                                                }
                                                            }
                                                        }

                                                        if (productPersonal.OrgStructureID.HasValue && productPersonal.RevisionNo.HasValue)
                                                        {
                                                            var productBonusRate = listProductBonusRate.Where(s => s.OrgStructureID.HasValue && s.OrgStructureID == productPersonal.OrgStructureID
                                                                && s.ProductID.HasValue && s.ProductID == productPersonal.ProductID && s.RevisionNo.HasValue && s.RevisionNo == productPersonal.RevisionNo)
                                                                .OrderByDescending(s => s.DateEffective).FirstOrDefault();

                                                            if (productBonusRate != null)
                                                            {
                                                                var bonusSupport = productBonusRate.BonusSupport.GetDouble();

                                                                if (!productPersonal.BonusPlan.HasValue || productPersonal.BonusPlan.GetDouble() == 0)
                                                                {
                                                                    productPersonal.BonusPlan = productBonusRate.BonusPlan.GetDouble();
                                                                }
                                                               
                                                                if (listWorkHistory.Any(s => s.EmployeeID == productPersonal.EmployeeID && !string.IsNullOrEmpty(s.JobTitleCode)
                                                                    && (s.JobTitleCode == AppSettings.JobtitleKCS || s.JobTitleCode == AppSettings.JobtitleDONGTHUNG)))
                                                                {
                                                                    productPersonal.BonusPlan = 1;
                                                                    bonusSupport = 0; ;
                                                                }

                                                                productPersonal.Amount2 = productPersonal.Amount1.GetDouble()
                                                                                        * productPersonal.BonusPlan
                                                                                        * productPersonal.Quantity.GetDouble();

                                                                productPersonal.BonusPlan = productPersonal.BonusPlan + bonusSupport;

                                                                productPersonal.Amount3 = productPersonal.Amount1.GetDouble()
                                                                                        * productPersonal.BonusPlan
                                                                                        * productPersonal.Quantity.GetDouble();

                                                                productPersonal.Amount4 = productPersonal.Amount3.GetDouble()
                                                                                        * productBonusRate.BonusLineLeader.GetDouble();

                                                                productPersonal.Amount5 = productPersonal.Amount3.GetDouble()
                                                                                        * productBonusRate.BonusSupervisor.GetDouble();

                                                                productPersonal.Amount6 = productPersonal.Amount3.GetDouble()
                                                                                        * productBonusRate.BonusManager.GetDouble();
                                                            }

                                                            if (listWorkHistory.Any(s => s.EmployeeID == productPersonal.EmployeeID && !string.IsNullOrEmpty(s.JobTitleCode)
                                                                && (s.JobTitleCode == AppSettings.JobtitleMay || s.JobTitleCode == AppSettings.JobtitleUI)
                                                                && !string.IsNullOrEmpty(s.OrgStructureCode) && !s.OrgStructureCode.Contains(AppSettings.OrgStructureSUB)))
                                                            {
                                                                productPersonal.Amount7 = productPersonal.Amount3;
                                                            }

                                                            if (listWorkHistory.Any(s => s.EmployeeID == productPersonal.EmployeeID && !string.IsNullOrEmpty(s.JobTitleCode)
                                                                && (s.JobTitleCode == AppSettings.JobtitleKCS || s.JobTitleCode == AppSettings.JobtitleDONGTHUNG)
                                                                && !string.IsNullOrEmpty(s.OrgStructureCode) && !s.OrgStructureCode.Contains(AppSettings.OrgStructureSUB)))
                                                            {
                                                                productPersonal.Amount8 = productPersonal.Amount3;
                                                            }
                                                        }
                                                    }
                                                }

                                            }
                                        });

                                        #endregion

                                        #region Tính tổng sản phẩm cá nhân hoặc phòng ban

                                        var listProductPersonalEmployee = listProductPersonal.GroupBy(s => new { s.EmployeeID, s.OrgStructureID, s.WorkHistoryID }).ToArray();

                                        Parallel.ForEach(listProductPersonalEmployee, parallelOptions, (productPersonalEmployee) =>
                                        {
                                            var productAnalysis = new D07_ProductAnalysis();

                                            productAnalysis.ID = Guid.NewGuid();
                                            productAnalysis.EmployeeID = productPersonalEmployee.Key.EmployeeID;
                                            productAnalysis.WorkHistoryID = productPersonalEmployee.Key.WorkHistoryID;
                                            productAnalysis.OrgStructureID = productPersonalEmployee.Key.OrgStructureID;
                                            productAnalysis.AnalysisType = ProductAnalysisType.Employee.ToString();
                                            productAnalysis.PayrollMonth = payrollMonth;
                                            productAnalysis.Amount1 = productPersonalEmployee.Sum(s => s.Amount1.GetDouble());
                                            productAnalysis.Amount2 = productPersonalEmployee.Sum(s => s.Amount2.GetDouble());
                                            productAnalysis.Amount3 = productPersonalEmployee.Sum(s => s.Amount3.GetDouble());
                                            productAnalysis.Amount4 = productPersonalEmployee.Sum(s => s.Amount4.GetDouble());
                                            productAnalysis.Amount5 = productPersonalEmployee.Sum(s => s.Amount5.GetDouble());
                                            productAnalysis.Amount6 = productPersonalEmployee.Sum(s => s.Amount6.GetDouble());
                                            productAnalysis.Amount7 = productPersonalEmployee.Sum(s => s.Amount7.GetDouble());
                                            productAnalysis.Amount8 = productPersonalEmployee.Sum(s => s.Amount8.GetDouble());
                                            productAnalysis.EfficiencyWeek1 = 0;
                                            productAnalysis.EfficiencyWeek2 = 0;
                                            productAnalysis.EfficiencyWeek3 = 0;
                                            productAnalysis.EfficiencyWeek4 = 0;
                                            productAnalysis.EfficiencyWeek5 = 0;
                                            productAnalysis.EfficiencyWeek6 = 0;

                                            lock (lockObject)
                                            {
                                                helper.AddObject(productAnalysis);
                                            }
                                        });

                                        #endregion

                                        #region Tính hiệu suất

                                        var listProductPersonalGroupEmployee = listProductPersonal.Where(s => s.EmployeeID.HasValue).GroupBy(s => s.EmployeeID).ToArray();

                                        Parallel.ForEach(listProductPersonalGroupEmployee, parallelOptions, (productPersonalGroupEmployee) =>
                                        {
                                            double sumLeaveHours = 0;
                                            double sumAnnualLeave = 0;
                                            int i = 0;
                                            var dateStart = fromDate;
                                            var dateEnd = DataHelper.GetLastDayOfWeek(fromDate);

                                            var productAnalysis = new D07_ProductAnalysis();
                                            productAnalysis.ID = Guid.NewGuid();
                                            productAnalysis.EmployeeID = productPersonalGroupEmployee.Key;
                                            productAnalysis.WorkHistoryID = productPersonalGroupEmployee.FirstOrDefault()?.WorkHistoryID;

                                            if (productAnalysis.WorkHistoryID.HasValue)
                                            {
                                                var workHistory = listWorkHistory.Where(s => s.ID == productAnalysis.WorkHistoryID).FirstOrDefault();
                                                if (workHistory != null && workHistory.OrgStructureID.HasValue)
                                                {
                                                    productAnalysis.OrgStructureID = workHistory.OrgStructureID;
                                                }
                                            }

                                            productAnalysis.AnalysisType = ProductAnalysisType.EmployeeGroup.ToString();
                                            productAnalysis.PayrollMonth = payrollMonth;
                                            productAnalysis.Amount1 = productPersonalGroupEmployee.Sum(s => s.Amount1.GetDouble());
                                            productAnalysis.Amount2 = productPersonalGroupEmployee.Sum(s => s.Amount2.GetDouble());
                                            productAnalysis.Amount3 = productPersonalGroupEmployee.Sum(s => s.Amount3.GetDouble());
                                            productAnalysis.Amount4 = productPersonalGroupEmployee.Sum(s => s.Amount4.GetDouble());
                                            productAnalysis.Amount5 = productPersonalGroupEmployee.Sum(s => s.Amount5.GetDouble());
                                            productAnalysis.Amount6 = productPersonalGroupEmployee.Sum(s => s.Amount6.GetDouble());
                                            productAnalysis.Amount7 = productPersonalGroupEmployee.Sum(s => s.Amount7.GetDouble());
                                            productAnalysis.Amount8 = productPersonalGroupEmployee.Sum(s => s.Amount8.GetDouble());
                                            productAnalysis.EfficiencyWeek1 = 0;
                                            productAnalysis.EfficiencyWeek2 = 0;
                                            productAnalysis.EfficiencyWeek3 = 0;
                                            productAnalysis.EfficiencyWeek4 = 0;
                                            productAnalysis.EfficiencyWeek5 = 0;
                                            productAnalysis.EfficiencyWeek6 = 0;

                                            var attendance = listAttendance.Where(s => s.EmployeeID == productPersonalGroupEmployee.Key).FirstOrDefault();
                                            if (attendance != null)
                                            {
                                                if (!string.IsNullOrEmpty(attendance.LeaveTypeCode1) && attendance.LeaveTypeCode1 == AppSettings.LeaveDayCode)
                                                {
                                                    sumLeaveHours += attendance.LeaveHours1.GetDouble();
                                                }

                                                if (!string.IsNullOrEmpty(attendance.LeaveTypeCode2) && attendance.LeaveTypeCode2 == AppSettings.LeaveDayCode)
                                                {
                                                    sumLeaveHours += attendance.LeaveHours2.GetDouble();
                                                }

                                                if (!string.IsNullOrEmpty(attendance.LeaveTypeCode3) && attendance.LeaveTypeCode3 == AppSettings.LeaveDayCode)
                                                {
                                                    sumLeaveHours += attendance.LeaveHours3.GetDouble();
                                                }

                                                if (!string.IsNullOrEmpty(attendance.LeaveTypeCode4) && attendance.LeaveTypeCode4 == AppSettings.LeaveDayCode)
                                                {
                                                    sumLeaveHours += attendance.LeaveHours4.GetDouble();
                                                }

                                                if (!string.IsNullOrEmpty(attendance.LeaveTypeCode5) && attendance.LeaveTypeCode5 == AppSettings.LeaveDayCode)
                                                {
                                                    sumLeaveHours += attendance.LeaveHours5.GetDouble();
                                                }

                                                if (!string.IsNullOrEmpty(attendance.LeaveTypeCode6) && attendance.LeaveTypeCode6 == AppSettings.LeaveDayCode)
                                                {
                                                    sumLeaveHours += attendance.LeaveHours6.GetDouble();
                                                }

                                                productAnalysis.TotalLeaveHours = sumLeaveHours;

                                                var totalHour = listD10Attendance.Where(s => s.EmployeeID.HasValue && s.EmployeeID == productPersonalGroupEmployee.Key)
                                                    .Sum(s => s.TotalHours.GetDouble());

                                                var totalPregnancyHours = listAttendanceItem.Where(s => s.AttendanceID.HasValue && s.AttendanceID == attendance.ID)
                                                    .Sum(s => s.PregnancyHours.GetDouble());

                                                productAnalysis.PaidWorkHours = (attendance.PaidWorkDay.GetDouble() * 8) - totalHour + sumLeaveHours - totalPregnancyHours;

                                                productAnalysis.TotalOvertimeHours = attendance.OvertimeHours1.GetDouble()
                                                                                   + attendance.OvertimeHours2.GetDouble()
                                                                                   + attendance.OvertimeHours3.GetDouble()
                                                                                   + attendance.OvertimeHours4.GetDouble()
                                                                                   + attendance.OvertimeHours5.GetDouble()
                                                                                   + attendance.OvertimeHours6.GetDouble()
                                                                                   + attendance.OvertimeHours7.GetDouble()
                                                                                   + attendance.OvertimeHours8.GetDouble();

                                                if (!string.IsNullOrEmpty(attendance.LeaveType1) && attendance.LeaveType1 == LeaveTypeBuget.AnnualLeave.ToString())
                                                {
                                                    sumAnnualLeave += attendance.LeaveHours1.GetDouble();
                                                }

                                                if (!string.IsNullOrEmpty(attendance.LeaveType2) && attendance.LeaveType2 == LeaveTypeBuget.AnnualLeave.ToString())
                                                {
                                                    sumAnnualLeave += attendance.LeaveHours2.GetDouble();
                                                }

                                                if (!string.IsNullOrEmpty(attendance.LeaveType3) && attendance.LeaveType3 == LeaveTypeBuget.AnnualLeave.ToString())
                                                {
                                                    sumAnnualLeave += attendance.LeaveHours3.GetDouble();
                                                }

                                                if (!string.IsNullOrEmpty(attendance.LeaveType4) && attendance.LeaveType4 == LeaveTypeBuget.AnnualLeave.ToString())
                                                {
                                                    sumAnnualLeave += attendance.LeaveHours4.GetDouble();
                                                }

                                                if (!string.IsNullOrEmpty(attendance.LeaveType5) && attendance.LeaveType5 == LeaveTypeBuget.AnnualLeave.ToString())
                                                {
                                                    sumAnnualLeave += attendance.LeaveHours5.GetDouble();
                                                }

                                                if (!string.IsNullOrEmpty(attendance.LeaveType6) && attendance.LeaveType6 == LeaveTypeBuget.AnnualLeave.ToString())
                                                {
                                                    sumAnnualLeave += attendance.LeaveHours6.GetDouble();
                                                }

                                                productAnalysis.TotalAnlHours = sumAnnualLeave;

                                                #region Tính hiệu suất theo từng tuần trong tháng                                            

                                                for (DateTime date = fromDate; date <= toDate; date = date.AddDays(1))
                                                {
                                                    if (date == dateEnd)
                                                    {
                                                        i++;
                                                        double sumLeaveHoursItem = 0;

                                                        var gSDWeek = listProductPersonal.Where(s => s.WorkDate.HasValue && s.WorkDate >= dateStart && s.WorkDate <= dateEnd
                                                            && s.EmployeeID.HasValue && s.EmployeeID == productPersonalGroupEmployee.Key).Sum(s => s.Amount2.GetDouble());

                                                        var listAttendanceItemByEmp = listAttendanceItem.Where(s => s.AttendanceID == attendance.ID
                                                            && s.AttendanceDate.HasValue && s.AttendanceDate >= dateStart && s.AttendanceDate <= dateEnd).ToArray();

                                                        double sumOvertimeHours = listAttendanceItemByEmp.Sum(s => s.OvertimeHours1.GetDouble()
                                                                                                                 + s.OvertimeHours2.GetDouble()
                                                                                                                 + s.OvertimeHours3.GetDouble()
                                                                                                                 + s.OvertimeHours4.GetDouble());

                                                        foreach (var attendanceItemByEmp in listAttendanceItemByEmp)
                                                        {
                                                            if (!string.IsNullOrEmpty(attendanceItemByEmp.LeaveTypeCode1) && attendanceItemByEmp.LeaveTypeCode1 == AppSettings.LeaveDayCode)
                                                            {
                                                                sumLeaveHoursItem += attendanceItemByEmp.LeaveHours1.GetDouble();
                                                            }

                                                            if (!string.IsNullOrEmpty(attendanceItemByEmp.LeaveTypeCode2) && attendanceItemByEmp.LeaveTypeCode2 == AppSettings.LeaveDayCode)
                                                            {
                                                                sumLeaveHoursItem += attendanceItemByEmp.LeaveHours2.GetDouble();
                                                            }

                                                            if (!string.IsNullOrEmpty(attendanceItemByEmp.LeaveTypeCode3)
                                                                && attendanceItemByEmp.LeaveTypeCode3 == AppSettings.LeaveDayCode)
                                                            {
                                                                sumLeaveHoursItem += attendanceItemByEmp.LeaveHours3.GetDouble();
                                                            }
                                                        }

                                                        var totalHourItem = listD10Attendance.Where(s => s.EmployeeID.HasValue && s.EmployeeID == productPersonalGroupEmployee.Key
                                                            && s.DateClass.HasValue && s.DateClass >= dateStart && s.DateClass <= dateEnd)
                                                            .Sum(s => s.TotalHours.GetDouble());

                                                        var totalPregnancyHoursItem = listAttendanceItemByEmp.Sum(s => s.PregnancyHours.GetDouble());

                                                        var sumWorkPaidHours = listAttendanceItemByEmp.Sum(s => s.WorkPaidHours.GetDouble()) - totalHourItem - totalPregnancyHoursItem;

                                                        double toTalHourWeek = sumWorkPaidHours + sumLeaveHoursItem + sumOvertimeHours;

                                                        if (toTalHourWeek != 0)
                                                        {
                                                            double efficiencyWeek = gSDWeek / 3600 / toTalHourWeek;

                                                            productAnalysis.SetPropertyValue(AppConstants.EfficiencyWeek + i, efficiencyWeek);
                                                        }

                                                        dateStart = dateEnd.AddDays(1);
                                                        dateEnd = dateEnd.AddDays(7);
                                                    }
                                                }

                                                var totalEfficiency = productAnalysis.PaidWorkHours + productAnalysis.TotalOvertimeHours;
                                                if (totalEfficiency != 0)
                                                {
                                                    productAnalysis.Efficiency = productAnalysis.Amount3.GetDouble() / totalEfficiency / 3600;
                                                }

                                                var employee = listEmployee.Where(s => s.ID == productPersonalGroupEmployee.Key).FirstOrDefault();
                                                if (employee != null)
                                                {
                                                    var dateFirstSeniority = AppSettings.DateFirstSeniority.TryGetValue<DateTime>();

                                                    if (employee.DateEmployment.HasValue)
                                                    {
                                                        if (employee.DateEmployment > dateFirstSeniority)
                                                        {
                                                            dateFirstSeniority = employee.DateEmployment.Value;
                                                        }
                                                    }

                                                    var seniorityMonth = (payrollMonth.Year - dateFirstSeniority.Year) * 12 + payrollMonth.Month - dateFirstSeniority.Month + 1;

                                                    var efficiency = listEfficiency.Where(s => s.SeniorityMonth == seniorityMonth).FirstOrDefault();
                                                    if (efficiency != null)
                                                    {
                                                        productAnalysis.EfficiencyRequest = efficiency.GetPropertyValue(AppConstants.Month + dateFirstSeniority.Month).TryGetValue<double>();
                                                    }
                                                }

                                                #endregion
                                            }

                                            lock (lockObject)
                                            {
                                                helper.AddObject(productAnalysis);
                                            }
                                        });

                                        #endregion

                                        #region Step 1:  Group D07_ProductPersonal theo DeparmentID Tổng GSD công nhân làm nên sản phầm trong chuyền                                  

                                        var listProductPersonalGroupDep = listProductPersonal.GroupBy(s => s.OrgStructureID).ToArray();

                                        Parallel.ForEach(listProductPersonalGroupDep, parallelOptions, (productPersonalGroupDep) =>
                                        {
                                            var productAnalysis = new D07_ProductAnalysis();

                                            if (productPersonalGroupDep.FirstOrDefault().WorkHistoryID.HasValue)
                                            {
                                                productAnalysis.WorkHistoryID = productPersonalGroupDep.FirstOrDefault().WorkHistoryID;
                                            }

                                            productAnalysis.ID = Guid.NewGuid();
                                            productAnalysis.OrgStructureID = productPersonalGroupDep.Key;
                                            productAnalysis.AnalysisType = ProductAnalysisType.Department.ToString();
                                            productAnalysis.PayrollMonth = payrollMonth;
                                            productAnalysis.Amount1 = 0;
                                            productAnalysis.Amount2 = 0;
                                            productAnalysis.Amount3 = 0;
                                            productAnalysis.Amount4 = 0;
                                            productAnalysis.Amount5 = 0;
                                            productAnalysis.Amount6 = 0;
                                            productAnalysis.Amount7 = productPersonalGroupDep.Sum(s => s.Amount7.GetDouble());
                                            productAnalysis.Amount8 = productPersonalGroupDep.Sum(s => s.Amount8.GetDouble());

                                            lock (lockObject)
                                            {
                                                listProductAnalysis.Add(productAnalysis);
                                            }
                                        });

                                        #endregion

                                        #region Step 2:  Group D07_ProductPersonal theo WorkHistoryID.OrgStructureID => Tổng các GSD của công nhân trong chuyền

                                        var listProductPersonalGroupByOrg = listProductPersonal.Where(s => s.WorkHistoryID.HasValue && s.D04_WorkHistory != null
                                            && s.D04_WorkHistory.OrgStructureID.HasValue).GroupBy(s => s.D04_WorkHistory.OrgStructureID).ToArray();

                                        Parallel.ForEach(listProductPersonalGroupByOrg, parallelOptions, (productPersonalGroupByOrg) =>
                                        {
                                            var productAnalysis = new D07_ProductAnalysis();

                                            if (productPersonalGroupByOrg.FirstOrDefault().WorkHistoryID.HasValue)
                                            {
                                                productAnalysis.WorkHistoryID = productPersonalGroupByOrg.FirstOrDefault().WorkHistoryID;
                                            }

                                            productAnalysis.ID = Guid.NewGuid();
                                            productAnalysis.OrgStructureID = productPersonalGroupByOrg.Key;
                                            productAnalysis.AnalysisType = ProductAnalysisType.Department.ToString();
                                            productAnalysis.PayrollMonth = payrollMonth;
                                            productAnalysis.Amount1 = productPersonalGroupByOrg.Sum(s => s.Amount1.GetDouble());
                                            productAnalysis.Amount2 = productPersonalGroupByOrg.Sum(s => s.Amount2.GetDouble());
                                            productAnalysis.Amount3 = productPersonalGroupByOrg.Sum(s => s.Amount3.GetDouble());
                                            productAnalysis.Amount4 = productPersonalGroupByOrg.Sum(s => s.Amount4.GetDouble());
                                            productAnalysis.Amount5 = productPersonalGroupByOrg.Sum(s => s.Amount5.GetDouble());
                                            productAnalysis.Amount6 = productPersonalGroupByOrg.Sum(s => s.Amount6.GetDouble());
                                            productAnalysis.Amount7 = 0;
                                            productAnalysis.Amount8 = 0;

                                            lock (lockObject)
                                            {
                                                listProductAnalysis.Add(productAnalysis);
                                            }
                                        });

                                        #endregion

                                        #endregion

                                        #region Lưu dữ liệu công của từng page phân trang lương sản phẩm

                                        processedRowCount += listSelectedEmployeeID.Count();
                                        processInfo.TimeEnd = helper.CurrentDate();//last modified
                                        var percent = (decimal)processedRowCount / totalRowCount;
                                        processInfo.ProcessPercent = (int)(percent * 100);

                                        processInfo.ProcessResult = processedRowCount.ToString();

                                        processInfo.ProcessResult += "/" + totalRowCount.ToString();

                                        if (processInfo.ProcessPercent == 100)
                                        {
                                            #region Tải dữ liệu cho từng page phân trang

                                            var helperDepartment = new DataAccessHelper();

                                            var listProductAnalysisGroupByDept = listProductAnalysis.GroupBy(s => s.OrgStructureID).ToArray();

                                            var listDeptID = listProductAnalysisGroupByDept.Select(s => s.Key).ToArray();
                                            var productAnalysisDeptQueryable = helperDepartment.CreateQueryable<D07_ProductAnalysis>(Guid.Empty,
                                                d => d.PayrollMonth.HasValue && d.PayrollMonth == payrollMonth
                                                && d.AnalysisType == ProductAnalysisType.Department.ToString()
                                                && d.OrgStructureID.HasValue && listDeptID.Contains(d.OrgStructureID));

                                            var listAttendanceByOrg = helperDepartment.CreateQueryable<D06_Attendance>(Guid.Empty, s =>
                                                s.EmployeeID.HasValue && s.AttendanceMonth.HasValue && s.AttendanceMonth == payrollMonth
                                                && s.D04_WorkHistory != null && s.D04_WorkHistory.OrgStructureID.HasValue
                                                && listDeptID.Contains(s.D04_WorkHistory.OrgStructureID))
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.WorkHistoryID,
                                                    s.D04_WorkHistory.OrgStructureID,
                                                    s.PaidWorkDay,
                                                    LeaveTypeCode1 = s.C06_LeaveType.Code,
                                                    LeaveTypeCode2 = s.C06_LeaveType1.Code,
                                                    LeaveTypeCode3 = s.C06_LeaveType2.Code,
                                                    LeaveTypeCode4 = s.C06_LeaveType3.Code,
                                                    LeaveTypeCode5 = s.C06_LeaveType4.Code,
                                                    LeaveTypeCode6 = s.C06_LeaveType5.Code,
                                                    LeaveType1 = s.C06_LeaveType.LeaveType,
                                                    LeaveType2 = s.C06_LeaveType1.LeaveType,
                                                    LeaveType3 = s.C06_LeaveType2.LeaveType,
                                                    LeaveType4 = s.C06_LeaveType3.LeaveType,
                                                    LeaveType5 = s.C06_LeaveType4.LeaveType,
                                                    LeaveType6 = s.C06_LeaveType5.LeaveType,
                                                    s.LeaveHours1,
                                                    s.LeaveHours2,
                                                    s.LeaveHours3,
                                                    s.LeaveHours4,
                                                    s.LeaveHours5,
                                                    s.LeaveHours6,
                                                    s.NightShiftHours,
                                                    s.OvertimeHours1,
                                                    s.OvertimeHours2,
                                                    s.OvertimeHours3,
                                                    s.OvertimeHours4,
                                                    s.OvertimeHours5,
                                                    s.OvertimeHours6,
                                                    s.OvertimeHours7,
                                                    s.OvertimeHours8
                                                }).ToArray();

                                            var listAttendanceByOrgID = listAttendanceByOrg.Select(s => s.ID).ToArray();
                                            var listAttendanceItemByOrg = helperDepartment.CreateQueryable<D06_AttendanceItem>(Guid.Empty, s =>
                                                s.AttendanceID.HasValue && listAttendanceByOrgID.Contains(s.AttendanceID.Value))
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.AttendanceID,
                                                    s.PregnancyHours
                                                }).ToArray();

                                            var listAttendanceByOrgEmpID = listAttendanceByOrg.Where(s => s.EmployeeID.HasValue)
                                                .Select(s => s.EmployeeID).Distinct().ToArray();

                                            var listD10AttendanceByOrg = helperDepartment.CreateQueryable<D10_Attendance>(Guid.Empty, s =>
                                                s.EmployeeID.HasValue && listAttendanceByOrgEmpID.Contains(s.EmployeeID)
                                                && s.DateClass.HasValue && s.DateClass >= fromDate && s.DateClass <= toDate)
                                                .Select(s => new
                                                {
                                                    s.ID,
                                                    s.EmployeeID,
                                                    s.TotalHours,
                                                    s.DateClass
                                                }).ToArray();

                                            var deletedCountproductAnalysisDept = helperDepartment.DeleteObject(productAnalysisDeptQueryable);

                                            #endregion

                                            #region Step 3: Group D07_ProductAnalysis tính ở Step 1 và Step 2 theo DepartmentID > Tổng các loại GSD của 1 phòng ban

                                            Parallel.ForEach(listProductAnalysisGroupByDept, parallelOptions, (productAnalysisGroupByDept) =>
                                            {
                                                double sumLeaveHours = 0;
                                                double totalOvertimeHours = 0;
                                                var productAnalysis = new D07_ProductAnalysis();
                                                productAnalysis.ID = Guid.NewGuid();

                                                productAnalysis.WorkHistoryID = productAnalysisGroupByDept.FirstOrDefault().WorkHistoryID;

                                                var listAttendanceDept = listAttendanceByOrg.Where(s => s.OrgStructureID == productAnalysisGroupByDept.Key).ToArray();

                                                var listAttendanceDeptEmID = listAttendanceDept.Select(s => s.EmployeeID).Distinct().ToArray();

                                                Parallel.ForEach(listAttendanceDept, parallelOptions, (attendanceDept) =>
                                                {
                                                    if (!string.IsNullOrEmpty(attendanceDept.LeaveTypeCode1) && attendanceDept.LeaveTypeCode1 == AppSettings.LeaveDayCode)
                                                    {
                                                        sumLeaveHours += attendanceDept.LeaveHours1.GetDouble();
                                                    }

                                                    if (!string.IsNullOrEmpty(attendanceDept.LeaveTypeCode2) && attendanceDept.LeaveTypeCode2 == AppSettings.LeaveDayCode)
                                                    {
                                                        sumLeaveHours += attendanceDept.LeaveHours2.GetDouble();
                                                    }

                                                    if (!string.IsNullOrEmpty(attendanceDept.LeaveTypeCode3) && attendanceDept.LeaveTypeCode3 == AppSettings.LeaveDayCode)
                                                    {
                                                        sumLeaveHours += attendanceDept.LeaveHours3.GetDouble();
                                                    }

                                                    if (!string.IsNullOrEmpty(attendanceDept.LeaveTypeCode4) && attendanceDept.LeaveTypeCode4 == AppSettings.LeaveDayCode)
                                                    {
                                                        sumLeaveHours += attendanceDept.LeaveHours4.GetDouble();
                                                    }

                                                    if (!string.IsNullOrEmpty(attendanceDept.LeaveTypeCode5) && attendanceDept.LeaveTypeCode5 == AppSettings.LeaveDayCode)
                                                    {
                                                        sumLeaveHours += attendanceDept.LeaveHours5.GetDouble();
                                                    }

                                                    if (!string.IsNullOrEmpty(attendanceDept.LeaveTypeCode6) && attendanceDept.LeaveTypeCode6 == AppSettings.LeaveDayCode)
                                                    {
                                                        sumLeaveHours += attendanceDept.LeaveHours6.GetDouble();
                                                    }

                                                    totalOvertimeHours += attendanceDept.OvertimeHours1.GetDouble()
                                                                        + attendanceDept.OvertimeHours2.GetDouble()
                                                                        + attendanceDept.OvertimeHours3.GetDouble()
                                                                        + attendanceDept.OvertimeHours4.GetDouble()
                                                                        + attendanceDept.OvertimeHours5.GetDouble()
                                                                        + attendanceDept.OvertimeHours6.GetDouble()
                                                                        + attendanceDept.OvertimeHours7.GetDouble()
                                                                        + attendanceDept.OvertimeHours8.GetDouble();
                                                });

                                                var listAttendanceByAna = listAttendanceByOrg.Where(s => s.OrgStructureID == productAnalysisGroupByDept.Key).ToArray();
                                                var listAttendanceIDByAna = listAttendanceByAna.Select(s => s.ID).ToArray();

                                                var totalPregnancyHours = listAttendanceItemByOrg.Where(s => listAttendanceIDByAna.Contains(s.AttendanceID.Value))
                                                    .Sum(s => s.PregnancyHours.GetDouble());

                                                productAnalysis.PaidWorkHours = listAttendanceByAna.Sum(s => s.PaidWorkDay.GetDouble() * 8)
                                                                              + sumLeaveHours - totalPregnancyHours;

                                                var totalHourDept = listD10AttendanceByOrg.Where(s => s.EmployeeID.HasValue
                                                    && listAttendanceDeptEmID.Contains(s.EmployeeID)).Sum(s => s.TotalHours.GetDouble());

                                                productAnalysis.TotalTrainHours = totalHourDept;
                                                productAnalysis.TotalLeaveHours = sumLeaveHours;
                                                productAnalysis.TotalOvertimeHours = totalOvertimeHours;
                                                productAnalysis.OrgStructureID = productAnalysisGroupByDept.Key;
                                                productAnalysis.AnalysisType = ProductAnalysisType.Department.ToString();
                                                productAnalysis.PayrollMonth = payrollMonth;
                                                productAnalysis.Amount1 = productAnalysisGroupByDept.Sum(s => s.Amount1.GetDouble());
                                                productAnalysis.Amount2 = productAnalysisGroupByDept.Sum(s => s.Amount2.GetDouble());
                                                productAnalysis.Amount3 = productAnalysisGroupByDept.Sum(s => s.Amount3.GetDouble());
                                                productAnalysis.Amount4 = productAnalysisGroupByDept.Sum(s => s.Amount4.GetDouble());
                                                productAnalysis.Amount5 = productAnalysisGroupByDept.Sum(s => s.Amount5.GetDouble());
                                                productAnalysis.Amount6 = productAnalysisGroupByDept.Sum(s => s.Amount6.GetDouble());
                                                productAnalysis.Amount7 = productAnalysisGroupByDept.Sum(s => s.Amount7.GetDouble());
                                                productAnalysis.Amount8 = productAnalysisGroupByDept.Sum(s => s.Amount8.GetDouble());

                                                var pluralityByOrg = listPlurality.Where(s => s.OrgStructureID.HasValue
                                                    && !string.IsNullOrEmpty(s.PluralityType) && s.PluralityType == PluralityType.Support.ToString()
                                                    && s.OrgStructureID == productAnalysisGroupByDept.Key).FirstOrDefault();

                                                if (pluralityByOrg != null && pluralityByOrg.RatePlurality.HasValue)
                                                {
                                                    var ratePlurality = pluralityByOrg.RatePlurality.GetDouble() != 0 ? pluralityByOrg.RatePlurality.GetDouble() : 1;

                                                    productAnalysis.Amount4 = productAnalysis.Amount4.GetDouble() / ratePlurality;
                                                    productAnalysis.Amount5 = productAnalysis.Amount5.GetDouble() / ratePlurality;
                                                    productAnalysis.Amount6 = productAnalysis.Amount6.GetDouble() / ratePlurality;
                                                    productAnalysis.Amount8 = productAnalysis.Amount8.GetDouble() / ratePlurality;
                                                }

                                                lock (lockObject)
                                                {
                                                    helperDepartment.AddObject(productAnalysis);
                                                }
                                            });

                                            var submitStatusDepartment = helperDepartment.SaveChanges(userID, 2000);
                                            var lastSaveChangesDepartment = helperDepartment.LastSaveChanges;

                                            #endregion

                                            if (submitStatusDepartment == SubmitStatus.Succeed)
                                            {
                                                processInfo.Status = ProcessStatus.Completed.ToString();
                                            }
                                            else
                                            {
                                                break;
                                            }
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

                        if (listAllEmployeeID.Count() == 0)
                        {
                            processInfo.ProcessPercent = 100;
                            processInfo.ProcessResult = "0/0";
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
                        processInfo.ProcessError = ex.GetExceptionMessage();
                        var submitStatus = processHelper.SaveChanges(userID);
                        throw;
                    }
                }
            }
        }


        private Dictionary<string, object> CreateDefaultElements()
        {
            var listElement = new Dictionary<string, object>();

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
