import { BookOpen, FileText, Map, MapPin, Users } from '@lucide/vue';
import { show } from '@/routes/campaigns';
import { index as members } from '@/routes/campaigns/members';
import { index as notes } from '@/routes/campaigns/notes';
import { index as places } from '@/routes/campaigns/places';
import { index as quests } from '@/routes/campaigns/quests';

export const campaignSections = {
    overview: { title: 'Aperçu', route: show, icon: Map },
    members: { title: 'Joueurs', route: members, icon: Users },
    places: { title: 'Lieux', route: places, icon: MapPin },
    quests: { title: 'Quêtes', route: quests, icon: BookOpen },
    notes: { title: 'Notes de séance', route: notes, icon: FileText },
};

export type CampaignSection = keyof typeof campaignSections;
