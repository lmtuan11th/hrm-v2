<?php
declare(strict_types=1);

namespace App\Controller;

class ProductBonusRatesController extends AppController
{
    use PayrollSetupActionsTrait;

    private const MODEL = 'ProductBonusRates';
    private const TITLE = 'Đơn giá thưởng sản phẩm';
    private const LABEL = 'đơn giá';

    /** Return only allowed units and active catalog options. */
    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->authorizedSetup('view');
        $this->setJsonResponse(['success' => true, 'data' => $table->referenceOptions()]);
    }
}
