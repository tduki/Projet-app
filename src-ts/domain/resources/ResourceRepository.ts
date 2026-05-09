import { Id } from "../shared/Id";
import { Resource } from "./Resource";

export interface ResourceRepository {
  getById(id: Id): Promise<Resource | null>;
  list(): Promise<Resource[]>;
  save(resource: Resource): Promise<void>;
}

