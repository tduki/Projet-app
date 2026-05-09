import fs from "node:fs";
import path from "node:path";

export class JsonStore<T extends { id: string }> {
  private readonly filePath: string;

  constructor(dir: string, filename: string) {
    if (!fs.existsSync(dir)) fs.mkdirSync(dir, { recursive: true });
    this.filePath = path.join(dir, filename);
    if (!fs.existsSync(this.filePath)) fs.writeFileSync(this.filePath, "[]", "utf-8");
  }

  readAll(): T[] {
    const raw = fs.readFileSync(this.filePath, "utf-8");
    return JSON.parse(raw) as T[];
  }

  writeAll(items: T[]) {
    fs.writeFileSync(this.filePath, JSON.stringify(items, null, 2), "utf-8");
  }

  upsert(item: T) {
    const items = this.readAll();
    const idx = items.findIndex((x) => x.id === item.id);
    if (idx >= 0) items[idx] = item;
    else items.push(item);
    this.writeAll(items);
  }
}

