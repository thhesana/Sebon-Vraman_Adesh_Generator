-- Allowance type of an international TADA row (chosen first on the Add International TADA page).
--   1 = General & 33%        (normal level rate; +33% for extra33percent_country)  -- default, all existing rows
--   2 = 50% Receiving Country (50% of the normal level rate, no 33% extra; country flagged receiving50percent_country)
--   3 = Host / Sponsored Country (reserved: not offered for saving yet)
-- Safe to run again: the column is added once.

IF COL_LENGTH('dbo.International_tada', 'allowance_type') IS NULL
    ALTER TABLE dbo.International_tada ADD allowance_type TINYINT NOT NULL
        CONSTRAINT DF_International_tada_allowance_type DEFAULT (1) WITH VALUES;
GO
