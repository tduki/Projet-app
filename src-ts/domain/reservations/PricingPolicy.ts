import { Credits } from "../credits/Credits";
import { Resource } from "../resources/Resource";
import { TimeRange } from "./TimeRange";

export interface PricingPolicy {
  price(resources: Resource[], timeRange: TimeRange): Credits;
}

