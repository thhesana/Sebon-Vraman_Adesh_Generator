-- "50% receiving city" flag on CityMaster (like receiving50percent_country on CountryMaster).
--   1 = 50% receiving city, 0 = not (default; every existing city starts at 0).
-- Edited on the City master add / edit pages. Safe to run again: the column is added once.

IF COL_LENGTH('dbo.CityMaster', 'receiving50percent_city') IS NULL
    ALTER TABLE dbo.CityMaster ADD receiving50percent_city BIT NOT NULL
        CONSTRAINT DF_CityMaster_receiving50percent DEFAULT (0) WITH VALUES;
GO
