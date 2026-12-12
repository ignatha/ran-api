-- Data contoh untuk mode lokal. Dijalankan oleh:
--   php artisan local:db --seed
--
-- Password disimpan plain text mengikuti cara aplikasi aslinya
-- (kolom GSUserInfo.UserPass dibandingkan langsung, bukan hash).

-- Akun game contoh:
--   tester  / tester123
--   player2 / player2123

INSERT OR IGNORE INTO "GSUserInfo"
    ("UserNum", "UserID", "UserPass", "UserEmail", "UserAvailable", "UserBlock", "UserPin", "CreateDate")
VALUES
    (1, 'tester', 'tester123', 'tester@example.com', 1, 0, NULL, '2024-01-01 00:00:00'),
    (2, 'player2', 'player2123', 'player2@example.com', 1, 0, NULL, '2024-01-02 00:00:00');

-- Karakter milik akun di atas
INSERT OR IGNORE INTO "ChaInfo"
    ("ChaNum", "UserNum", "ChaName", "ChaLevel", "ChaExp", "ChaMoney", "ChaSchool", "ChaClass",
     "ChaOnline", "ChaDeleted", "ChaGuName", "GuNum", "ContributionPoint",
     "ChaPointNotRefundable", "ChaPointRefundable", "ChaCreateDate")
VALUES
    (1, 1, 'HeroTester', 120, 5000, 1000000, 0, 1, 0, 0, 'Legends', 1, 500, 100, 50, '2024-01-05 00:00:00'),
    (2, 2, 'DarkPlayer', 90, 2500, 250000, 1, 2, 0, 0, '', 0, 100, 0, 0, '2024-01-06 00:00:00');

-- Guild + region (leaderboard clubbattle)
INSERT OR IGNORE INTO "GuildInfo"
    ("GuNum", "ChaNum", "GuDeputy", "GuName", "GuMoney", "GuIncomeMoney")
VALUES
    (1, 1, 2, 'Legends', 500000, 50000);

INSERT OR IGNORE INTO "GuildRegion" ("GuNum", "RegionID", "RegionTax")
VALUES
    (1, 1, 5);

-- Locker / inventory uang
INSERT OR IGNORE INTO "UserInven" ("UserNum", "UserMoney")
VALUES
    (1, 75000),
    (2, 5000);

-- Master item + item di inventory karakter
INSERT OR IGNORE INTO "ItemList" ("ItemMain", "ItemSub", "ItemName")
VALUES
    (83, 1, 'Sword of Legends'),
    (84, 1, 'Health Potion');

INSERT OR IGNORE INTO "Item"
    ("ItemNum", "ChaNum", "ItemMID", "ItemSID", "ItemUUID", "ItemCreateDate", "ItemMakeType", "InvenType")
VALUES
    (1, 1, 83, 1, 'D73A2E6C-04C4-11EC-90EF-8446C8A2AB16', '2024-02-01 10:00:00', 0, 0),
    (2, 2, 84, 1, 'A11B22C3-04C4-11EC-90EF-8446C8A2AB17', '2024-02-02 10:00:00', 0, 0);

-- Webshop: katalog + contoh transaksi
INSERT OR IGNORE INTO "ShopItemMap"
    ("ProductNum", "ItemMain", "ItemSub", "ItemName", "hidden", "ItemPrice", "Itemstock", "date", "ItemComment")
VALUES
    (1, 83, 1, 'Sword of Legends', 0, 1000, 9999, '2024-02-01', 'contoh produk'),
    (2, 84, 1, 'Health Potion', 0, 100, 9999, '2024-02-01', 'contoh produk');

INSERT OR IGNORE INTO "ShopPurchase"
    ("PurNum", "UserUID", "ProductNum", "PurPrice", "PurIDRef", "PurFlag", "PurChgDate")
VALUES
    (1, 'tester', 1, 1000, 'TR-0001', 0, '2024-02-03 12:00:00');

-- Log contoh (laporan GM / money / item / kill-dead)
INSERT OR IGNORE INTO "LogGmCommand" ("Seq", "ChaNum", "Command", "Param", "ExecuteDate")
VALUES
    (1, 1, '/getmoney', '1000', '2024-02-04 09:00:00'),
    (2, 1, '/level', '120', '2024-02-04 09:05:00');

INSERT OR IGNORE INTO "LogMoneyNotify" ("Seq", "ChaNum", "oldmoney", "newmoney", "cause", "ChangeDate")
VALUES
    (1, 1, 990000, 1000000, 'gm command', '2024-02-04 09:00:00'),
    (2, 2, 260000, 250000, 'purchase', '2024-02-04 10:00:00');

INSERT OR IGNORE INTO "ItemLog"
    ("ExchangeNum", "NIDMain", "NIDSub", "ItemUUID", "ItemFrom", "ItemTo", "ExchangeDate", "ExchangeFlag")
VALUES
    (1, 83, 1, 'D73A2E6C-04C4-11EC-90EF-8446C8A2AB16', 1, 2, '2024-02-05 08:00:00', 0);

INSERT OR IGNORE INTO "LogKillDead" ("Seq", "ChaNum", "ChaKill", "ChaDead")
VALUES
    (1, 1, 15, 3),
    (2, 2, 7, 9);

-- CCU contoh untuk hari ini (dipakai endpoint get_ccu)
INSERT INTO "UserCount" ("PlayerCount", "InsertionTime")
SELECT 25, datetime('now')
WHERE NOT EXISTS (SELECT 1 FROM "UserCount");

-- Poin / EPanel
INSERT OR IGNORE INTO "Points" ("UserNum", "UserName", "EPoint")
VALUES
    (1, 'tester', 100),
    (2, 'player2', 50);
