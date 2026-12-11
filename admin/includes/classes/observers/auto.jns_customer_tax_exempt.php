<?php
/**
 * zenX Customer Tax Exempt — admin observer.
 * Adds the Tax Exempt field to Customers > edit and saves it.
 */
class zcObserverJnsCustomerTaxExempt extends base
{
    public function __construct()
    {
        $this->attach($this, [
            'NOTIFY_ADMIN_CUSTOMERS_CUSTOMER_EDIT',
            'NOTIFY_ADMIN_CUSTOMER_UPDATE',
            'ADMIN_CUSTOMER_UPDATE',
        ]);
    }

    public function update(&$class, $eventID, $p1, &$p2, &$p3 = null, &$p4 = null, &$p5 = null, &$p6 = null)
    {
        global $db;
        switch ($eventID) {
            case 'NOTIFY_ADMIN_CUSTOMERS_CUSTOMER_EDIT':
                $customerId = (int)($p1->customers_id ?? 0);
                $current = '';
                if ($customerId > 0) {
                    try {
                        $row = $db->Execute(
                            "SELECT customers_tax_exempt FROM " . TABLE_CUSTOMERS .
                            " WHERE customers_id = " . $customerId . " LIMIT 1"
                        );
                        if (!$row->EOF) {
                            $current = (string)($row->fields['customers_tax_exempt'] ?? '');
                        }
                    } catch (Throwable $e) {
                        $current = '';
                    }
                }
                $descriptions = [];
                $taxRows = $db->Execute(
                    "SELECT DISTINCT tax_description FROM " . TABLE_TAX_RATES_DESCRIPTION .
                    " ORDER BY tax_description"
                );
                foreach ($taxRows as $taxRow) {
                    $descriptions[] = $taxRow['tax_description'];
                }
                $help = '<br><span class="help-block">' .
                    (defined('NOTES_JNS_TAX_EXEMPT') ? NOTES_JNS_TAX_EXEMPT : '') .
                    ($descriptions !== [] ? '<br><br>' . htmlspecialchars(implode(', ', $descriptions), ENT_COMPAT, 'UTF-8') : '') .
                    '</span>';
                $p2[] = [
                    'label' => defined('ENTRY_JNS_TAX_EXEMPT') ? ENTRY_JNS_TAX_EXEMPT : 'Tax Exempt',
                    'fieldname' => 'customers_tax_exempt',
                    'input' => zen_draw_textarea_field(
                        'customers_tax_exempt', 'soft', '100%', '2',
                        htmlspecialchars($current, ENT_COMPAT, 'UTF-8'),
                        'class="noEditor form-control"'
                    ) . $help,
                ];
                break;

            case 'NOTIFY_ADMIN_CUSTOMER_UPDATE':
            case 'ADMIN_CUSTOMER_UPDATE':
                if (!isset($_POST['customers_tax_exempt'])) {
                    break;
                }
                $customerId = (int)$p1;
                if ($customerId <= 0) {
                    break;
                }
                try {
                    zen_db_perform(
                        TABLE_CUSTOMERS,
                        ['customers_tax_exempt' => zen_db_prepare_input(trim((string)$_POST['customers_tax_exempt']))],
                        'update',
                        "customers_id = " . $customerId
                    );
                } catch (Throwable $e) {
                    // Column missing pre-install: do not break customer save.
                }
                break;
        }
    }
}
