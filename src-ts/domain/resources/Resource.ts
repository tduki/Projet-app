import { Id } from "../shared/Id";

export type ResourceKind = "DESK" | "ROOM" | "PROJECTOR";

export class Resource {
  readonly id: Id;
  readonly kind: ResourceKind;
  name: string;
  baseCreditsPerHour: number;

  constructor(params: { id: Id; kind: ResourceKind; name: string; baseCreditsPerHour: number }) {
    this.id = params.id;
    this.kind = params.kind;
    this.name = params.name;
    this.baseCreditsPerHour = params.baseCreditsPerHour;
  }
}

