-- =====================================================================
--  Caretaker Go rebrand (formerly Nyatta Ploti) — run ONCE on an existing database.
--  New installs already get these defaults from schema.sql.
--    mysql -u USER -p DBNAME < database/rebrand_caretaker_go.sql
-- =====================================================================

-- New accounts default to the Battle Cloud palette.
ALTER TABLE acc_accounts
  ALTER palette SET DEFAULT 'battle',
  ALTER color_primary SET DEFAULT '#0D98FF',
  ALTER color_nav SET DEFAULT '#000000',
  ALTER color_soft SET DEFAULT '#F4F7FB';

-- Accounts that never changed the old default (Shuka red) move to Battle Cloud.
-- Accounts that picked their own palette or custom colours are left alone.
UPDATE acc_accounts
   SET palette = 'battle', color_primary = '#0D98FF', color_nav = '#000000', color_soft = '#F4F7FB'
 WHERE palette = 'shuka' AND color_primary = '#C8102E' AND color_nav = '#111111';

-- Platform settings that still carry the old name.
UPDATE az_settings SET svalue = 'Caretaker Go' WHERE skey = 'company_name' AND svalue = 'Nyatta Ploti';
UPDATE az_settings SET svalue = REPLACE(svalue, 'nyattaploti.co.ke', 'caretakergo.co.ke') WHERE svalue LIKE '%nyattaploti.co.ke%';
