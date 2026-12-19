CREATE TABLE IF NOT EXISTS "migrations"(
  "id" integer primary key autoincrement not null,
  "migration" varchar not null,
  "batch" integer not null
);
CREATE TABLE IF NOT EXISTS "samples"(
  "id" integer primary key autoincrement not null,
  "key" varchar not null,
  "status" varchar check("status" in('draft', 'published')) not null default 'draft',
  "nickname" varchar check("nickname" is not null or "id" > 1),
  "active" tinyint(1) not null default '1',
  "price" numeric not null,
  "notes" clob not null,
  "created_at" datetime
);
CREATE UNIQUE INDEX "samples_key_unique" on "samples"("key");
INSERT INTO migrations VALUES(1,'2026_01_01_000000_create_samples_table',1);
