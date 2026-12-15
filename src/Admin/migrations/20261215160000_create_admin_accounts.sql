-- Admin accounts, created by the admin:create-user command. The demo account
-- exists only while the app runs in demo mode.
CREATE TABLE admin_user (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    username text NOT NULL UNIQUE,
    -- Argon2id, as produced by password_hash()
    password_hash text NOT NULL,
    demo boolean NOT NULL DEFAULT false,
    created_at timestamptz NOT NULL DEFAULT now()
);

-- Server side sessions. The browser holds the token in a cookie, we store its SHA-256.
CREATE TABLE admin_session (
    token_hash text PRIMARY KEY,
    user_id bigint NOT NULL REFERENCES admin_user ON DELETE CASCADE,
    -- Synchronizer token against CSRF, sent back by the admin UI in a header
    csrf_token text NOT NULL,
    expires_at timestamptz NOT NULL
);

CREATE INDEX admin_session_expires_at ON admin_session (expires_at);
