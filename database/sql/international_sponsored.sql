-- Type c (Host / Sponsored Country) of International_tada (allowance_type = 3).
--   host_receiving50 : 1 = the host country is a 50% receiving country (Type b rules for the
--                      country / city lists and for the days that are not sponsored), default 0.
--   sponsored_dates  : comma-separated AD dates (YYYY-MM-DD) ticked as covered by the host/sponsor;
--                      each such date pays a flat USD 25 (12.50 for the half last date). NULL / empty = none.
-- Day weights: every travel date counts 1 day, the last date 0.5 (same total as totalday).
-- Idempotent: safe to run more than once.
IF COL_LENGTH('dbo.International_tada', 'host_receiving50') IS NULL
    ALTER TABLE dbo.International_tada ADD host_receiving50 BIT NOT NULL
        CONSTRAINT DF_International_tada_host_receiving50 DEFAULT (0) WITH VALUES;
GO
IF COL_LENGTH('dbo.International_tada', 'sponsored_dates') IS NULL
    ALTER TABLE dbo.International_tada ADD sponsored_dates NVARCHAR(MAX) NULL;
GO
