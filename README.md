# zenX Customer Tax Exempt v1.0.0

Per-customer tax exemption for Zen Cart 2.2.x, encapsulated.

- Admin: Customers > edit a customer > **Tax Exempt** field. Enter `ALL` for
  full exemption, or a comma-separated list of tax descriptions (exactly as
  shown under Locations/Taxes > Tax Rates, for example `State Tax 7.0%`) for partial
  exemption. Blank = not exempt. `1`, `yes`, `true`, `exempt` are treated as ALL.
- Storefront checkout, order totals and shipping tax all use the core
  tax functions, so exempt customers are charged no tax on exempt descriptions;
  the tax line reads "Tax Exempt".
- Uses the `customers.customers_tax_exempt` TEXT column (created on install if
  missing), compatible with values stored by the legacy Customer Tax-Exempt
  plugin. Uninstall leaves the column and its data in place.
- Guest checkout is never exempt. Wholesale "Tax Exempt" pricing config in
  core continues to work independently.

## License

Licensed under the GNU General Public License v2.0 — see LICENSE.

---

## Install

1. Back up your store files and database, and test on a copy of your store
   first if you can.
2. Unzip the download and copy the plugin folder so the store contains
   `zc_plugins/JnsCustomerTaxExempt/v1.0.0/manifest.php` (that is, upload the `JnsCustomerTaxExempt`
   folder into `zc_plugins/`, keeping the `v1.0.0` version folder inside it).
   Do not rename the `JnsCustomerTaxExempt` folder and do not copy the files loose into
   the store root. No core files are edited.
3. In Zen Cart admin go to **Modules > Plugin Manager**, find the plugin,
   and click **Install**.
4. Edit a customer under **Customers** and set the **Tax Exempt** field:
   `ALL` for full exemption, or a comma-separated list of your tax
   descriptions for partial exemption. Blank = not exempt.

## Upgrade

Back up first. Replace `zc_plugins/JnsCustomerTaxExempt/v1.0.0/` with
the new package contents (or add the newer version folder) and run the
Plugin Manager upgrade/install as prompted. The
`customers_tax_exempt` column and its values are kept.

## Uninstall

In **Modules > Plugin Manager**, uninstall **zenX Customer Tax Exempt**.
That removes the admin field and the storefront tax-exemption observer,
so checkout tax returns to core behaviour.

## Data retained / purge (complete removal)

Retained on uninstall, on purpose: the `customers.customers_tax_exempt`
TEXT column and every value in it (compatible with the legacy Customer
Tax-Exempt plugin), so reinstalling reconnects to the same exemptions.
The plugin creates no tables and no configuration settings.

To purge completely after uninstalling, delete the
`zc_plugins/JnsCustomerTaxExempt/` folder. Only if you are sure nothing
else uses the exemption field, also run the SQL below, replacing
`PREFIX_` with your Zen Cart `DB_PREFIX` (often blank). **Warning:**
this permanently deletes all stored exemption values.

```sql
ALTER TABLE PREFIX_customers DROP COLUMN customers_tax_exempt;
```

## External services

**None.** The plugin makes no external service calls; exemption checks
run entirely against your own store's customer and tax-rate tables.
