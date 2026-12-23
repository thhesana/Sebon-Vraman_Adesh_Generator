-- Super-admin flag on login users: 1 = super admin, 0 = normal user (default).
-- Safe to run again: the column and its default are added once; existing users get 0.

IF COL_LENGTH('dbo.Users', 'IsSuperadmin') IS NULL
    ALTER TABLE dbo.Users ADD IsSuperadmin BIT NOT NULL
        CONSTRAINT DF_Users_IsSuperadmin DEFAULT (0) WITH VALUES;
GO
