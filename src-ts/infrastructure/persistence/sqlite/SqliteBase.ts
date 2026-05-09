import { openDb } from "./SqliteDb";

export class SqliteBase {
  protected readonly db: ReturnType<typeof openDb>;

  constructor(sqlitePath: string) {
    this.db = openDb(sqlitePath);
  }
}

