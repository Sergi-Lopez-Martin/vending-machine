-- Executed by the postgres image entrypoint once, when the data volume is
-- first initialized. Creates the database the backend test suite targets
-- (hardcoded in backend/phpunit.xml), owned by the init user (POSTGRES_USER),
-- so `make test` never touches the development data.
CREATE DATABASE vending_test;
