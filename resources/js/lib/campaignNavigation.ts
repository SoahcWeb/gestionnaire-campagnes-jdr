import { BookOpen, FileText, Map, MapPin, Users } from '@lucide/vue';
import { show } from '@/routes/campaigns';
import { index as members } from '@/routes/campaigns/members';
import { index as notes } from '@/routes/campaigns/notes';
import { index as places, show as showPlace } from '@/routes/campaigns/places';
import { index as quests, show as showQuest } from '@/routes/campaigns/quests';

export const campaignSections = {
    overview: { title: 'Aperçu', route: show, icon: Map },
    members: { title: 'Joueurs', route: members, icon: Users },
    places: { title: 'Lieux', route: places, icon: MapPin },
    quests: { title: 'Quêtes', route: quests, icon: BookOpen },
    notes: { title: 'Notes de séance', route: notes, icon: FileText },
};

export type CampaignSection = keyof typeof campaignSections;

export type CampaignEntrySection = 'places' | 'quests';

export type CampaignEntry = { id: number; name: string };

export function isCampaignEntrySection(
    section: unknown,
): section is CampaignEntrySection {
    return section === 'places' || section === 'quests';
}

export function campaignEntryUrl(
    section: CampaignEntrySection,
    campaignId: number,
    entryId: number,
) {
    return section === 'places'
        ? showPlace.url({ campaign: campaignId, place: entryId })
        : showQuest.url({ campaign: campaignId, quest: entryId });
}
