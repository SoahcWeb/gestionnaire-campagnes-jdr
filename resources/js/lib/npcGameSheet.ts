export type GameSheetValue = string | number | null;

export type GameSheetField = {
    label: string;
    min?: number;
    max?: number;
    options?: Record<string, string>;
    dice?: boolean;
};

export type GameSheetSchema = {
    label: string;
    fields: Record<string, GameSheetField>;
    lists: Record<
        string,
        { label: string; fields: Record<string, GameSheetField> }
    >;
};

export type GameSheetThresholds = {
    normal: number;
    hard: number;
    extreme: number;
};

export type NpcGameSheet = {
    ruleset: string;
    values: Record<string, GameSheetValue>;
    lists: Record<string, Record<string, GameSheetValue>[]>;
    derived?: Record<string, GameSheetValue>;
    missingEssentials?: string[];
    thresholds?: {
        values?: Record<string, GameSheetThresholds>;
        skills?: (GameSheetThresholds | null)[];
    } | null;
};

export function normalizeGameSheet(value: unknown): NpcGameSheet | null {
    const isRecord = (entry: unknown): entry is Record<string, unknown> =>
        entry !== null && typeof entry === 'object' && !Array.isArray(entry);
    if (
        !isRecord(value) ||
        typeof value.ruleset !== 'string' ||
        !value.ruleset
    ) {
        return null;
    }

    const sheet = value as NpcGameSheet;
    return {
        ...sheet,
        values: isRecord(sheet.values) ? sheet.values : {},
        lists: isRecord(sheet.lists)
            ? Object.fromEntries(
                  Object.entries(sheet.lists).map(([key, rows]) => [
                      key,
                      Array.isArray(rows) ? rows.filter(isRecord) : [],
                  ]),
              )
            : {},
        thresholds: isRecord(sheet.thresholds) ? sheet.thresholds : null,
        missingEssentials: Array.isArray(sheet.missingEssentials)
            ? sheet.missingEssentials
            : [],
    };
}

export function editableGameSheet(
    ruleset: string,
    sheet?: NpcGameSheet | null,
): NpcGameSheet {
    return {
        ruleset,
        values: { ...sheet?.values },
        lists: Object.fromEntries(
            Object.entries(sheet?.lists ?? {}).map(([key, rows]) => [
                key,
                rows.map((row) => ({ ...row })),
            ]),
        ),
    };
}
