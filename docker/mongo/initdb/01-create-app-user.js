// Runs once, when the data volume is empty (official image feature).
// Creates the application user with the least privileges it needs:
// read/write (and index management) on its own database only.
const database = process.env.MONGO_APP_DATABASE;

db.getSiblingDB(database).createUser({
  user: process.env.MONGO_APP_USERNAME,
  pwd: process.env.MONGO_APP_PASSWORD,
  roles: [{ role: 'readWrite', db: database }],
});
