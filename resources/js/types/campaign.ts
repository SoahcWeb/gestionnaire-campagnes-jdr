export type CampaignSettings = {
    house_rules?: string | null;
    expected_players?: number | null;
    starting_experience?: string | null;
    include_themes?: string | null;
    avoid_themes?: string | null;
    map_mode?: 'none' | 'upload' | 'generate';
    map_description?: string | null;
    map_style?: string | null;
};

export type CampaignQuestPreview = {
    id: number;
    title: string;
    status: 'proposed' | 'saved';
    image_url?: string | null;
};

export type QuestImageSettings = {
    mode: 'default' | 'upload' | 'generate';
    description?: string | null;
    style?: string | null;
};

export type QuestDetails = {
    description?: string | null;
    objective?: string | null;
    secondary_objectives?: string | null;
    duration?: string | null;
    difficulty?: string | null;
    mood?: string | null;
    rewards?: string | null;
    consequences?: string | null;
    private_notes?: string | null;
    type?: string | null;
    start_place_id?: number | null;
    place_ids?: number[];
    character_ids?: number[];
    quest_ids?: number[];
};
