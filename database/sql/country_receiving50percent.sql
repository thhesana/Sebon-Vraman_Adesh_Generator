-- "50% receiving country" flag on CountryMaster, next to extra33percent_country.
--   1 = 50% receiving country, 0 = not (default; every existing country starts at 0).
-- Edited on the Country master page. Safe to run again: the column is added once.

IF COL_LENGTH('dbo.CountryMaster', 'receiving50percent_country') IS NULL
    ALTER TABLE dbo.CountryMaster ADD receiving50percent_country BIT NOT NULL
        CONSTRAINT DF_CountryMaster_receiving50percent DEFAULT (0) WITH VALUES;
GO
