-- Optional exchange-rate date of an International_tada batch: when set, the print form uses the
-- USD rate (USDForex) of this AD date instead of the form date's. NULL = use form_date (default).
-- Idempotent: safe to run more than once.
IF COL_LENGTH('dbo.International_tada', 'exchange_rate_date') IS NULL
    ALTER TABLE dbo.International_tada ADD exchange_rate_date DATE NULL;
GO
