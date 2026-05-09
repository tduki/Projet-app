import { Resource, ResourceKind } from "../../../domain/resources/Resource";
import { ResourceRepository } from "../../../domain/resources/ResourceRepository";
import { Id } from "../../../domain/shared/Id";
import { JsonStore } from "./JsonStore";

type ResourceRow = { id: string; kind: ResourceKind; name: string; baseCreditsPerHour: number };

export class FileResourceRepository implements ResourceRepository {
  private readonly store: JsonStore<ResourceRow>;

  constructor(dataDir: string) {
    this.store = new JsonStore<ResourceRow>(dataDir, "resources.json");
  }

  async getById(id: Id) {
    const row = this.store.readAll().find((r) => r.id === id.value);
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
    return this.store.readAll().map(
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
    this.store.upsert({
      id: resource.id.value,
      kind: resource.kind,
      name: resource.name,
      baseCreditsPerHour: resource.baseCreditsPerHour
    });
  }
}

