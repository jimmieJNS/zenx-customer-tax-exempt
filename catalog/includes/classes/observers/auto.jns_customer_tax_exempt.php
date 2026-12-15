<?php
/**
 * zenX Customer Tax Exempt — storefront observer.
 *
 * Reads customers.customers_tax_exempt for the logged-in customer:
 *   'ALL' (or 1/yes/true/exempt) = exempt from every tax
 *   'State Tax 7.0%, ...'           = exempt from those tax descriptions only
 *   blank/NULL                   = not exempt
 * Hooks the core tax-function override notifiers, so checkout, order
 * totals, shipping tax and ZX POS (all core tax functions) honor it.
 */
class zcObserverJnsCustomerTaxExempt extends base
{
    private ?bool $exemptAll = null;
    private array $exemptDescriptions = [];
    private ?int $loadedForCustomer = null;

    public function __construct()
    {
        $this->attach($this, [
            'NOTIFY_CUSTOMER_IS_TAX_EXEMPT',
            'NOTIFY_ZEN_GET_TAX_RATE_OVERRIDE',
            'NOTIFY_ZEN_GET_TAX_DESCRIPTION_OVERRIDE',
            'NOTIFY_ZEN_GET_MULTIPLE_TAX_RATES_OVERRIDE',
            'NOTIFY_ZEN_GET_ALL_TAX_DESCRIPTIONS_OVERRIDE',
        ]);
    }

    private function loadExemptions(): bool
    {
        $customerId = (int)($_SESSION['customer_id'] ?? 0);
        if ($customerId <= 0 || (function_exists('zen_in_guest_checkout') && zen_in_guest_checkout())) {
            $this->exemptAll = false;
            $this->exemptDescriptions = [];
            $this->loadedForCustomer = 0;
            return false;
        }
        if ($this->loadedForCustomer === $customerId && $this->exemptAll !== null) {
            return $this->exemptAll || $this->exemptDescriptions !== [];
        }
        global $db;
        $this->exemptAll = false;
        $this->exemptDescriptions = [];
        $this->loadedForCustomer = $customerId;
        try {
            $check = $db->Execute(
                "SELECT customers_tax_exempt FROM " . TABLE_CUSTOMERS .
                " WHERE customers_id = " . $customerId . " LIMIT 1"
            );
        } catch (Throwable $e) {
            return false; // column missing pre-install: never break checkout
        }
        if ($check->EOF) {
            return false;
        }
        $value = trim((string)($check->fields['customers_tax_exempt'] ?? ''));
        if ($value === '') {
            return false;
        }
        if (in_array(strtoupper($value), ['ALL', '1', 'YES', 'TRUE', 'EXEMPT'], true)) {
            $this->exemptAll = true;
            return true;
        }
        foreach (explode(',', $value) as $description) {
            $description = trim($description);
            if ($description !== '') {
                $this->exemptDescriptions[] = $description;
            }
        }
        return $this->exemptDescriptions !== [];
    }

    /** Tax rates for a class/zone with exempt descriptions removed. */
    private function applicableRates(int $classId, int $countryId, int $zoneId): array
    {
        global $db;
        if ($countryId === -1 && $zoneId === -1) {
            $countryId = (int)($_SESSION['customer_country_id']
                ?? (defined('STORE_COUNTRY') ? STORE_COUNTRY : 0));
            $zoneId = (int)($_SESSION['customer_zone_id']
                ?? (defined('STORE_ZONE') ? STORE_ZONE : 0));
        }
        $languageId = (int)($_SESSION['languages_id'] ?? 1);
        $result = $db->Execute(
            "SELECT tr.tax_rate, tr.tax_priority, trd.tax_description
               FROM " . TABLE_TAX_RATES . " tr
               LEFT JOIN " . TABLE_TAX_RATES_DESCRIPTION . " trd
                      ON trd.tax_rates_id = tr.tax_rates_id AND trd.language_id = " . $languageId . "
               LEFT JOIN " . TABLE_ZONES_TO_GEO_ZONES . " za ON za.geo_zone_id = tr.tax_zone_id
              WHERE tr.tax_class_id = " . $classId . "
                AND (za.zone_country_id IS NULL OR za.zone_country_id = 0 OR za.zone_country_id = " . $countryId . ")
                AND (za.zone_id IS NULL OR za.zone_id = 0 OR za.zone_id = " . $zoneId . ")
              ORDER BY tr.tax_priority ASC"
        );
        $rates = [];
        foreach ($result as $row) {
            if (in_array(trim((string)$row['tax_description']), $this->exemptDescriptions, true)) {
                continue;
            }
            $rates[] = $row;
        }
        return $rates;
    }

    public function update(&$class, $eventID, $p1, &$p2, &$p3 = null, &$p4 = null, &$p5 = null)
    {
        if (!$this->loadExemptions()) {
            return;
        }
        $exemptLabel = defined('TAX_EXEMPT_DESCRIPTION') ? TAX_EXEMPT_DESCRIPTION : 'Tax Exempt';

        switch ($eventID) {
            case 'NOTIFY_CUSTOMER_IS_TAX_EXEMPT':
                // Partial exemption still filters per-description below;
                // only claim full exemption here when it really is ALL,
                // otherwise core would zero every tax.
                if ($this->exemptAll) {
                    $p2 = true;
                }
                break;

            case 'NOTIFY_ZEN_GET_TAX_RATE_OVERRIDE':
                if ($this->exemptAll) {
                    $p2 = 0;
                    break;
                }
                $rates = $this->applicableRates((int)$p1['class_id'], (int)$p1['country_id'], (int)$p1['zone_id']);
                if ($rates === []) {
                    $p2 = 0;
                    break;
                }
                // Mirror core priority/compounding math.
                $aggregate = 1;
                $factor = 1;
                $priorRate = 1;
                $priority = 0;
                foreach ($rates as $rate) {
                    $current = 1 + (float)$rate['tax_rate'] / 100;
                    if ((int)$rate['tax_priority'] <= $priority) {
                        $factor = $priorRate * $current;
                    } else {
                        $priority = (int)$rate['tax_priority'];
                        $priorRate = $aggregate;
                        $factor = $current * $aggregate;
                        $aggregate = 1;
                    }
                    $aggregate += $factor - 1;
                }
                $p2 = 100 * ($aggregate - 1);
                break;

            case 'NOTIFY_ZEN_GET_TAX_DESCRIPTION_OVERRIDE':
                if ($this->exemptAll) {
                    $p2 = $exemptLabel;
                    break;
                }
                $rates = $this->applicableRates((int)$p1['class_id'], (int)$p1['country_id'], (int)$p1['zone_id']);
                $p2 = $rates === []
                    ? $exemptLabel
                    : implode(' + ', array_column($rates, 'tax_description'));
                break;

            case 'NOTIFY_ZEN_GET_MULTIPLE_TAX_RATES_OVERRIDE':
                if ($this->exemptAll) {
                    $p2 = [$exemptLabel => 0];
                    break;
                }
                $rates = $this->applicableRates((int)$p1['class_id'], (int)$p1['country_id'], (int)$p1['zone_id']);
                if ($rates === []) {
                    $p2 = [$exemptLabel => 0];
                    break;
                }
                $ratesArray = [];
                $aggregate = 1;
                $factor = 1;
                $priorRate = 1;
                $priority = 0;
                foreach ($rates as $rate) {
                    $current = 1 + (float)$rate['tax_rate'] / 100;
                    if ((int)$rate['tax_priority'] <= $priority) {
                        $factor = $priorRate * $current;
                    } else {
                        $priority = (int)$rate['tax_priority'];
                        $priorRate = $aggregate;
                        $factor = $current * $aggregate;
                        $aggregate = 1;
                    }
                    $ratesArray[$rate['tax_description']] = 100 * ($factor - $priorRate);
                    $aggregate += $factor - 1;
                }
                $p2 = $ratesArray;
                break;

            case 'NOTIFY_ZEN_GET_ALL_TAX_DESCRIPTIONS_OVERRIDE':
                if ($this->exemptAll) {
                    $p2 = [$exemptLabel => 0];
                }
                break;
        }
    }
}
