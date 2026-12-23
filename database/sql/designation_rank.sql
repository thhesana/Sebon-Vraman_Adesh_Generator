-- Rank of each position (Position Master), 1 = highest. Orders reports "by designation" and the
-- Old Int'l Travel list for staff not in the contact directory. Editable on the Position Master page.
-- Safe to run again: the column is added once and only empty ranks are filled.

IF COL_LENGTH('dbo.DesignationTypeMaster', 'position_rank') IS NULL
    ALTER TABLE dbo.DesignationTypeMaster ADD position_rank INT NULL;
GO

UPDATE d SET position_rank = r.position_rank
FROM dbo.DesignationTypeMaster d
JOIN (VALUES
    ('Chairman', 1), ('Executive Director', 2), ('Acting Executive Director', 3), ('Nimitta ED', 4),
    ('Deputy Executive Director', 5), ('Director', 6), ('Director (CA)', 7), ('Acting Director', 8),
    ('Deputy Director', 9), ('Assistant Director', 10), ('Assistant Director-C.A.', 11), ('Officer', 12),
    ('Senior Assistant', 13), ('Assistant', 14), ('Driver First', 15), ('Driver Third', 16),
    ('Support Staff(1)', 17), ('Support Staff(4)', 18), ('Support Staff(5)', 19), ('Cleaner', 20)
) AS r (designationType, position_rank) ON LTRIM(RTRIM(d.designationType)) = r.designationType
WHERE d.position_rank IS NULL;
GO
