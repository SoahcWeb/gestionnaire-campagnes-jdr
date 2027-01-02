const placeCardFrames = {
    summary: 'description-publique',
    readAloud: 'description-a-lire-aux-joueurs',
    atmosphere: 'ambiance-et-acces',
    points: 'points-interet',
    gm: 'reperes-du-mj',
    dangers: 'dangers-et-obstacles',
    characters: 'pnj-presents',
} as const;

export type PlaceCardFrame = keyof typeof placeCardFrames;

function hasPlaceArtwork(
    system?: string,
): system is 'cthulhu' | 'dnd5e' | 'vampire' | 'starwars' {
    return (
        system === 'cthulhu' ||
        system === 'dnd5e' ||
        system === 'vampire' ||
        system === 'starwars'
    );
}

export function placeDefaultImageUrl(system?: string): string {
    return hasPlaceArtwork(system)
        ? `/images/campaigns/places/place-default-${system}-1024x600.webp`
        : '/images/campaigns/places/place-bg-dnd5e.png';
}

const placesBackgroundFiles = new Map([
    ['dnd', 'places-bg-dnd5e.webp'],
    ['starwars', 'places-bg-starwars.webp'],
    ['vampire', 'places-bg-vampire.webp'],
    ['cthulhu', 'places-bg-cthulhu.webp'],
]);

export function placesBackgroundUrl(theme: string): string {
    const file = placesBackgroundFiles.get(theme) ?? 'places-bg-dnd5e.webp';

    return `/images/campaigns/places/${file}`;
}

export function campaignListBackgroundUrl(
    section: string,
    system?: string,
): string | undefined {
    if (!hasPlaceArtwork(system)) return;

    if (section === 'places') {
        return `/images/campaigns/places/place-background-${system}.webp`;
    }

    if (section === 'quests') {
        return `/images/campaigns/quests/quest-background-${system}.webp`;
    }
}

export function placeBannerUrl(system?: string): string {
    const artwork = hasPlaceArtwork(system) ? system : 'dnd5e';

    return `/images/campaigns/places/place-banner-${artwork}-cloud.png`;
}

export function placePanoramaUrl(system?: string): string | undefined {
    if (!hasPlaceArtwork(system)) return;

    return `/images/campaigns/places/place-banner-${system}-panorama.webp`;
}

export function placeCountPlaqueUrl(system?: string): string | undefined {
    if (!hasPlaceArtwork(system)) return;

    return `/images/campaigns/places/onglet-vide-${system}.png`;
}

export function placeCountLabels(places: Pick<CampaignPlace, 'status'>[]) {
    const total = places.length;
    const visited = places.filter(({ status }) => status === 'visited').length;

    return {
        total: `${total} ${total > 1 ? 'lieux' : 'lieu'}`,
        visited: `${visited} ${visited > 1 ? 'visités' : 'visité'}`,
    };
}

export function placeCardFrameUrl(frame: PlaceCardFrame, system?: string) {
    if (!hasPlaceArtwork(system)) return;

    return `/images/campaigns/places/${system}/frames/fond-${placeCardFrames[frame]}-${system}.webp`;
}

export const placeTypes = {
    city: 'Ville',
    village: 'Village',
    region: 'Région',
    forest: 'Forêt',
    building: 'Bâtiment',
    ruins: 'Ruines',
    dungeon: 'Donjon',
    other: 'Autre',
};

export const placeStatuses = {
    undiscovered: 'À découvrir',
    discovered: 'Découvert',
    visited: 'Visité',
};

export const placePublicFields = {
    ambience: 'Ambiance',
    sensory_details: 'Détails sensoriels',
    access: 'Accès au lieu',
};

export const placeInteractionFields = {
    interactions: 'Interactions possibles',
    public_clues: 'Indices accessibles aux joueurs',
    examinable: 'Éléments à examiner',
    consequences: 'Conséquences possibles',
};

export const placePrivateFields = {
    clues: 'Pistes et révélations',
    dangers: 'Dangers et obstacles',
    notes: 'Notes du maître de jeu',
    secrets: 'Secrets',
    moment: 'Moment',
    event: 'Événement',
};

export type PlaceOption = {
    id: number;
    name: string;
    description?: string | null;
};
export type PlaceSession = { id: number; played_at: string };
export type PlaceNote = {
    id: number;
    created_at: string;
    campaign_place_id?: number | null;
    game_session_id?: number | null;
    public_text: string | null;
    private_text?: string | null;
    update_url?: string;
};
export type PlaceVisit = {
    date: string;
    group?: string | null;
    session_id?: number | null;
    comment?: string | null;
};
export type PlaceEditTab = 'general' | 'description' | 'links' | 'secrets';
export type PlaceRelation =
    | 'character_ids'
    | 'quest_ids'
    | 'neighbor_ids'
    | 'note_ids';
export type PlaceRelations = {
    key: PlaceRelation;
    label: string;
    options: PlaceOption[];
}[];

export type CampaignPlace = PlaceOption & {
    ai_generated?: boolean;
    ai_image_generated?: boolean;
    description: string | null;
    type?: keyof typeof placeTypes;
    status?: keyof typeof placeStatuses;
    summary?: string | null;
    details?:
        | (Partial<
              Record<
                  | keyof typeof placePublicFields
                  | keyof typeof placeInteractionFields,
                  string | null
              >
          > &
              Partial<Record<PlaceRelation, (number | string)[]>> & {
                  points_of_interest?: {
                      name: string;
                      description?: string | null;
                  }[];
                  region?: string | null;
                  visits?: (string | PlaceVisit)[];
              })
        | null;
    private_details?:
        | (Partial<Record<keyof typeof placePrivateFields, string | null>> & {
              quick_notes?: { date: string; text: string }[];
          })
        | null;
    image_url?: string;
    update_url?: string;
    activity_url?: string;
};

type PlaceProviderEstimate = {
    model: string;
    source: string | null;
    usd: number | null;
    credits: number | null;
};

export type PlaceGenerationPricing = {
    creditsPerUsd: number | null;
    manualCredits: number;
    text:
        | (PlaceProviderEstimate & {
              rates: {
                  input: number;
                  output: number;
                  cachedInput: number;
              } | null;
              tokens: { input: number; output: number; cachedInput: number };
          })
        | null;
    image:
        | (PlaceProviderEstimate & {
              quality: string;
              resolution: string;
          })
        | null;
};

export type PlaceGenerationContext = {
    name: string;
    gameType: string | null;
    description: string | null;
    context: string | null;
    includeThemes: string | null;
    avoidThemes: string | null;
};

export type PlaceProposal = Pick<
    CampaignPlace,
    | 'name'
    | 'type'
    | 'status'
    | 'summary'
    | 'description'
    | 'details'
    | 'private_details'
>;
