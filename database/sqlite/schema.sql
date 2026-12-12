-- Skema lokal (SQLite) untuk API RAN Universe.
-- Satu file memuat semua "database" logis dari SQL Server:
--   RanUser              -> GSUserInfo, UserCount
--   RanPanel2            -> Points
--   RanGameS1            -> ChaInfo, GuildInfo, GuildRegion, UserInven, Item, ItemList
--   staging_apiranuniv   -> ShopItemMap, ShopPurchase, logs (Laravel default)
--   RanLogS1             -> ItemLog, LogGmCommand, LogMoneyNotify, LogKillDead
--
-- Tabel diletakkan di database utama (main) dan di-ATTACH lewat alias,
-- karena SQLite tidak mendukung nama tiga bagian (db.dbo.tabel).

PRAGMA journal_mode = WAL;
PRAGMA foreign_keys = OFF;

-- ===========================================================================
-- RanUser
-- ===========================================================================
CREATE TABLE IF NOT EXISTS "GSUserInfo" (
    "UserNum"        INTEGER PRIMARY KEY AUTOINCREMENT,
    "UserID"         TEXT    NOT NULL UNIQUE,
    "UserPass"       TEXT    NOT NULL DEFAULT '',
    "UserEmail"      TEXT    NOT NULL DEFAULT '',
    "UserAvailable"  INTEGER NOT NULL DEFAULT 1,
    "UserBlock"      INTEGER NOT NULL DEFAULT 0,
    "UserBlockDate"  TEXT             DEFAULT '1970-02-01 00:00:00',
    "ChatBlockDate"  TEXT             DEFAULT '1970-02-01 00:00:00',
    "UserLoginState" INTEGER NOT NULL DEFAULT 0,
    "IsUse2ndPass"   INTEGER NOT NULL DEFAULT 0,
    "UserPin"        TEXT             DEFAULT NULL,
    "CreateDate"     TEXT             DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS "UserCount" (
    "Seq"           INTEGER PRIMARY KEY AUTOINCREMENT,
    "PlayerCount"   INTEGER NOT NULL DEFAULT 0,
    "InsertionTime" TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- ===========================================================================
-- RanPanel2
-- ===========================================================================
CREATE TABLE IF NOT EXISTS "Points" (
    "UserNum"  INTEGER NOT NULL DEFAULT 0,
    "UserName" TEXT    NOT NULL DEFAULT '',
    "EPoint"   INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY ("UserNum")
);

-- ===========================================================================
-- RanGameS1
-- ===========================================================================
CREATE TABLE IF NOT EXISTS "ChaInfo" (
    "ChaNum"               INTEGER PRIMARY KEY AUTOINCREMENT,
    "UserNum"              INTEGER NOT NULL DEFAULT 0,
    "ChaName"              TEXT    NOT NULL DEFAULT '',
    "ChaLevel"             INTEGER NOT NULL DEFAULT 1,
    "ChaExp"               INTEGER NOT NULL DEFAULT 0,
    "ChaMoney"             INTEGER NOT NULL DEFAULT 0,
    "ChaSchool"            INTEGER NOT NULL DEFAULT 0,
    "ChaClass"             INTEGER NOT NULL DEFAULT 0,
    "ChaOnline"            INTEGER NOT NULL DEFAULT 0,
    "ChaDeleted"           INTEGER NOT NULL DEFAULT 0,
    "ChaGuName"            TEXT             DEFAULT '',
    "GuNum"                INTEGER NOT NULL DEFAULT 0,
    "ContributionPoint"    INTEGER NOT NULL DEFAULT 0,
    "ChaPointNotRefundable" INTEGER NOT NULL DEFAULT 0,
    "ChaPointRefundable"   INTEGER NOT NULL DEFAULT 0,
    "ChaCreateDate"        TEXT             DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS "IX_ChaInfo_UserNum" ON "ChaInfo" ("UserNum");
CREATE INDEX IF NOT EXISTS "IX_ChaInfo_ChaName" ON "ChaInfo" ("ChaName");

CREATE TABLE IF NOT EXISTS "GuildInfo" (
    "GuNum"          INTEGER PRIMARY KEY AUTOINCREMENT,
    "ChaNum"         INTEGER NOT NULL DEFAULT 0,
    "GuDeputy"       INTEGER NOT NULL DEFAULT 0,
    "GuName"         TEXT    NOT NULL DEFAULT '',
    "GuMoney"        INTEGER NOT NULL DEFAULT 0,
    "GuIncomeMoney"  INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS "GuildRegion" (
    "GuNum"      INTEGER NOT NULL DEFAULT 0,
    "RegionID"   INTEGER NOT NULL DEFAULT 0,
    "RegionTax"  INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY ("GuNum", "RegionID")
);

CREATE TABLE IF NOT EXISTS "UserInven" (
    "UserNum"   INTEGER PRIMARY KEY AUTOINCREMENT,
    "UserMoney" INTEGER NOT NULL DEFAULT 0
);

-- Inventori karakter; dipakai laporan item (ItemMID/ItemSID, ItemUUID).
CREATE TABLE IF NOT EXISTS "Item" (
    "ItemNum"        INTEGER PRIMARY KEY AUTOINCREMENT,
    "ChaNum"         INTEGER NOT NULL DEFAULT 0,
    "ItemMID"        INTEGER NOT NULL DEFAULT 0,
    "ItemSID"        INTEGER NOT NULL DEFAULT 0,
    "ItemUUID"       TEXT             DEFAULT '',
    "ItemCreateDate" TEXT             DEFAULT (datetime('now')),
    "ItemMakeType"   INTEGER NOT NULL DEFAULT 0,
    "InvenType"      INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX IF NOT EXISTS "IX_Item_MID_SID" ON "Item" ("ItemMID", "ItemSID");

-- Master nama item.
CREATE TABLE IF NOT EXISTS "ItemList" (
    "ItemMain" INTEGER NOT NULL DEFAULT 0,
    "ItemSub"  INTEGER NOT NULL DEFAULT 0,
    "ItemName" TEXT    NOT NULL DEFAULT '',
    PRIMARY KEY ("ItemMain", "ItemSub")
);

-- ===========================================================================
-- staging_apiranuniv (webshop + log Laravel)
-- ===========================================================================
CREATE TABLE IF NOT EXISTS "ShopItemMap" (
    "ProductNum"  INTEGER PRIMARY KEY AUTOINCREMENT,
    "ItemMain"    INTEGER NOT NULL DEFAULT 0,
    "ItemSub"     INTEGER NOT NULL DEFAULT 0,
    "ItemName"    TEXT    NOT NULL DEFAULT '',
    "hidden"      INTEGER NOT NULL DEFAULT 0,
    "ItemPrice"   INTEGER NOT NULL DEFAULT 0,
    "Itemstock"   INTEGER NOT NULL DEFAULT 0,
    "ItemSS"      TEXT             DEFAULT NULL,
    "date"        TEXT             DEFAULT NULL,
    "ItemComment" TEXT             DEFAULT NULL,
    "ItemCfg"     TEXT             DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS "ShopPurchase" (
    "PurNum"     INTEGER PRIMARY KEY AUTOINCREMENT,
    "UserUID"    TEXT    NOT NULL DEFAULT '',
    "ProductNum" INTEGER NOT NULL DEFAULT 0,
    "PurPrice"   INTEGER NOT NULL DEFAULT 0,
    "PurIDRef"   TEXT    NOT NULL DEFAULT '',
    "PurFlag"    INTEGER NOT NULL DEFAULT 0,
    "PurChgDate" TEXT             DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS "logs" (
    "id"           INTEGER PRIMARY KEY AUTOINCREMENT,
    "username"     TEXT DEFAULT NULL,
    "user_email"   TEXT DEFAULT NULL,
    "method"       TEXT DEFAULT NULL,
    "data"         TEXT DEFAULT NULL,
    "err_response" TEXT DEFAULT NULL,
    "ip_address"   TEXT DEFAULT NULL,
    "created_at"   TEXT DEFAULT NULL
);

-- ===========================================================================
-- RanLogS1
-- ===========================================================================
CREATE TABLE IF NOT EXISTS "ItemLog" (
    "ExchangeNum"  INTEGER PRIMARY KEY AUTOINCREMENT,
    "NIDMain"      INTEGER NOT NULL DEFAULT 0,
    "NIDSub"       INTEGER NOT NULL DEFAULT 0,
    "ItemUUID"     TEXT             DEFAULT '',
    "ItemFrom"     INTEGER NOT NULL DEFAULT 0,
    "ItemTo"       INTEGER NOT NULL DEFAULT 0,
    "ExchangeDate" TEXT             DEFAULT (datetime('now')),
    "ExchangeFlag" INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX IF NOT EXISTS "IX_ItemLog_MID_SID" ON "ItemLog" ("NIDMain", "NIDSub");

CREATE TABLE IF NOT EXISTS "LogGmCommand" (
    "Seq"         INTEGER PRIMARY KEY AUTOINCREMENT,
    "ChaNum"      INTEGER NOT NULL DEFAULT 0,
    "Command"     TEXT             DEFAULT '',
    "Param"       TEXT             DEFAULT '',
    "ExecuteDate" TEXT             DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS "LogMoneyNotify" (
    "Seq"        INTEGER PRIMARY KEY AUTOINCREMENT,
    "ChaNum"     INTEGER NOT NULL DEFAULT 0,
    "oldmoney"   INTEGER NOT NULL DEFAULT 0,
    "newmoney"   INTEGER NOT NULL DEFAULT 0,
    "cause"      TEXT             DEFAULT '',
    "ChangeDate" TEXT             DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS "LogKillDead" (
    "Seq"     INTEGER PRIMARY KEY AUTOINCREMENT,
    "ChaNum"  INTEGER NOT NULL DEFAULT 0,
    "ChaKill" INTEGER NOT NULL DEFAULT 0,
    "ChaDead" INTEGER NOT NULL DEFAULT 0
);

-- ===========================================================================
-- Tabel framework Laravel (login web / reset password)
-- ===========================================================================
CREATE TABLE IF NOT EXISTS "users" (
    "id"                INTEGER PRIMARY KEY AUTOINCREMENT,
    "name"              TEXT NOT NULL,
    "email"             TEXT NOT NULL UNIQUE,
    "email_verified_at" TEXT DEFAULT NULL,
    "password"          TEXT NOT NULL,
    "remember_token"    TEXT DEFAULT NULL,
    "created_at"        TEXT DEFAULT NULL,
    "updated_at"        TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS "password_resets" (
    "email"      TEXT NOT NULL,
    "token"      TEXT NOT NULL,
    "created_at" TEXT DEFAULT NULL
);
CREATE INDEX IF NOT EXISTS "IX_password_resets_email" ON "password_resets" ("email");
