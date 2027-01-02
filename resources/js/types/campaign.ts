export type CampaignCreationOptions = {
    editions: Record<string, string>;
    frames: Record<string, string | null>;
    theme: string;
    imageUrl: string;
};

export type CampaignSettings = {
    npc_ruleset?: string | null;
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
    ai_generated?: boolean;
    ai_image_generated?: boolean;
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
export type CampaignTimelineSession = {
    id: number;
    number: number | null;
    title: string | null;
    date: string;
    start_time: string;
    end_time: string | null;
    end_date: string | null;
    type: import('@/lib/calendar').SessionType | null;
    location: string | null;
    status: import('@/lib/calendar').SessionStatus;
    status_label: string;
    description: string | null;
    url: string;
    notes: {
        id: number;
        public_text: string | null;
        private_text?: string | null;
    }[];
    places: { id: number; name: string; url: string }[];
    private_notes?: string | null;
};
