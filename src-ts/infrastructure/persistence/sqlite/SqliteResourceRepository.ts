import { Resource, ResourceKind } from "../../../domain/resources/Resource";
import { ResourceRepository } from "../../../domain/resources/ResourceRepository";
import { Id } from "../../../domain/shared/Id";
import { SqliteBase } from "./SqliteBase";

export class SqliteResourceRepository extends SqliteBase implements ResourceRepository {
  async getById(id: Id) {
    const row = this.db
      .prepare("SELECT id, kind, name, baseCreditsPerHour FROM resources WHERE id = ?")
      .get(id.value) as
      | { id: string; kind: ResourceKind; name: string; baseCreditsPerHour: number }
      | undefined;
    return row
      ? new Resource({
          id: new Id(row.id),
          kind: row.kind,
          name: row.name,
          baseCreditsPerHour: row.baseCreditsPerHour
        })
      : null;
  }

  async list() {
    const rows = this.db
      .prepare("SELECT id, kind, name, baseCreditsPerHour FROM resources ORDER BY kind, name")
      .all() as { id: string; kind: ResourceKind; name: string; baseCreditsPerHour: number }[];
    return rows.map(
      (r) =>
        new Resource({
          id: new Id(r.id),
          kind: r.kind,
          name: r.name,
          baseCreditsPerHour: r.baseCreditsPerHour
        })
    );
  }

  async save(resource: Resource) {
    this.db
      .prepare(
        "INSERT INTO resources (id, kind, name, baseCreditsPerHour) VALUES (?, ?, ?, ?) ON CONFLICT(id) DO UPDATE SET kind=excluded.kind, name=excluded.name, baseCreditsPerHour=excluded.baseCreditsPerHour"
      )
      .run(resource.id.value, resource.kind, resource.name, resource.baseCreditsPerHour);
  }
}

