$res = pg_query($conn, "
    CREATE TABLE IF NOT EXISTS users (
        phone_number VARCHAR(20) PRIMARY KEY,
        trial_start TIMESTAMP DEFAULT NOW(),
        activated INT DEFAULT 0,
        free_transfers_used INT DEFAULT 0
    );
");
pg_query($conn, "ALTER TABLE users ADD COLUMN IF NOT EXISTS free_transfers_used INT DEFAULT 0");
