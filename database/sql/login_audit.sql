-- Login audit log (database only, no screen): one row per login attempt, logout and password change.
-- Written by App\Support\LoginAudit. Safe to run again.
-- event: login_success | login_failed | password_change_required | password_changed | logout

IF OBJECT_ID('dbo.LoginAudit', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.LoginAudit (
        LoginAudit_id BIGINT IDENTITY(1, 1) NOT NULL CONSTRAINT PK_LoginAudit PRIMARY KEY,
        user_id       INT           NULL,      -- Users.user_id when the username exists
        username      NVARCHAR(50)  NOT NULL,  -- as typed (also for unknown usernames)
        event         VARCHAR(30)   NOT NULL,
        reason        NVARCHAR(200) NULL,      -- why a login failed
        ip_address    VARCHAR(45)   NULL,
        user_agent    NVARCHAR(500) NULL,
        created_at    DATETIME      NOT NULL CONSTRAINT DF_LoginAudit_created_at DEFAULT (GETDATE())
    );
    CREATE INDEX IX_LoginAudit_created_at ON dbo.LoginAudit (created_at);
    CREATE INDEX IX_LoginAudit_username ON dbo.LoginAudit (username, created_at);
END
GO
