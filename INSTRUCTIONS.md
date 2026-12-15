# zenX Customer Tax Exempt — Instructions

Version v1.0.0 · Requires Zen Cart 2.2.0, 2.2.1 or 2.2.2 · Author: zenX

## What it does

Per-customer tax exemption. Set `ALL` (or a comma-separated list of tax descriptions) on a customer in admin, and checkout, order totals and POS charge no tax for the exempt descriptions. It uses the `customers_tax_exempt` column, the same column the legacy Customer Tax-Exempt plugin used, so existing values carry over.

## Requirements

Zen Cart 2.2.x only. No other plugin required.

## Install

1. In your Zen Cart admin, go to **Modules > Plugin Manager**.
2. If the plugin is already listed, skip to step 4. Otherwise, upload the
   plugin folder (`JnsCustomerTaxExempt`) into your store's
   `zc_plugins/` directory, keeping the version folder inside it
   (`zc_plugins/JnsCustomerTaxExempt/v1.0.0/`).
3. In **Modules > Plugin Manager**, find the plugin in the list and click
   **Install**. The installer creates the tables and settings it needs.
4. If your admin profile does not see the new menu item, go to
   **Admin > Admins > Admin Profiles**, edit your profile, and tick the
   new page.
5. Test on a copy of your store first if you can, and take a backup
   (files + database) before installing any plugin.

## Uninstall

Go to **Modules > Plugin Manager**, select the plugin and click
**Uninstall**. Uninstalling removes the plugin's files from the store
and its admin pages. Check the plugin's own notes below for anything
it stores in the database that uninstalling does or does not remove.

## Configure

There are no plugin settings. The exemption is set per customer, on the customer edit page in admin, in the tax-exempt field: enter `ALL` to exempt the customer from all tax, or a comma-separated list of tax descriptions (for example the name of a state or county tax) to exempt only those.

## How to use it

1. Open the customer in **Customers > Customers** and edit them.
2. In the tax-exempt field enter `ALL`, or the tax description(s) that do not apply to them, and save.
3. Their next checkout will not charge tax for the exempt descriptions.

Day to day: set it when a tax-exempt customer (for example a reseller with a certificate) gives you their paperwork, and clear it if their exemption ends.

## Notes and conflicts

The field matches on tax descriptions, so the wording must match your tax setup. Check a test order for the customer before relying on it.

---
*zenX plugin for Zen Cart. Install on a test copy of your store first, and keep a backup.*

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
