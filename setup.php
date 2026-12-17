pg_query_params($conn, "INSERT INTO users (phone_number) VALUES ($1) ON CONFLICT DO NOTHING", ['09153239545']);
