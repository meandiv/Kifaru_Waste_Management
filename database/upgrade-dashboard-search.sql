USE kifaru;

CREATE INDEX idx_users_role_name ON users(role,full_name);
CREATE INDEX idx_accounts_name ON accounts(name);
CREATE INDEX idx_properties_name ON properties(name);
CREATE INDEX idx_estates_name ON estates(name);
CREATE INDEX idx_payments_reference ON payments(reference);
