-- Mail sending configuration (one row), edited on the Configuration page (super admins only).
--   SendMail     1 = send the travel notification mails, 0 = do not send (batches stay queued, unsent)
--   SenderEmail  mailbox the Microsoft Graph sendMail call sends from
--   SenderName   display name on the mails
-- The Azure app credentials (ClientID / ClientSecret / TenantID) are NOT stored here: they stay in the
-- shared MicrosoftOAuthConfig table (config mail.oauth_config_table).
-- Safe to run again: the table is created once and seeded with the current .env values only when empty.

IF OBJECT_ID('dbo.MailConfiguration', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.MailConfiguration (
        MailConfiguration_id INT IDENTITY(1, 1) NOT NULL CONSTRAINT PK_MailConfiguration PRIMARY KEY,
        SendMail     BIT           NOT NULL CONSTRAINT DF_MailConfiguration_SendMail DEFAULT (1),
        SenderEmail  NVARCHAR(200) NOT NULL,
        SenderName   NVARCHAR(200) NULL,
        updatedBy    NVARCHAR(100) NULL,
        updateddate  DATETIME      NULL
    );
END
GO

IF NOT EXISTS (SELECT 1 FROM dbo.MailConfiguration)
    INSERT INTO dbo.MailConfiguration (SendMail, SenderEmail, SenderName, updateddate)
    VALUES (1, N'hr@sebon.gov.np', N'HR Section, Securities Board of Nepal', GETDATE());
GO
