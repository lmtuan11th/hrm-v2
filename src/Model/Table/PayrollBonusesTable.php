<?php
declare(strict_types=1);

namespace App\Model\Table;

/** Award rows are written only by the calculation service, under the payroll catalog lock. */
class PayrollBonusesTable extends ProductCatalogTable
{
}
