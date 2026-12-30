<script setup lang="ts">
import { CalendarDays, Dices, UserRound, UsersRound } from '@lucide/vue';
import CampaignArtwork from '@/components/CampaignArtwork.vue';

defineProps<{
    campaign: {
        id: number;
        name: string;
        game_type: string | null;
        game_master: string | null;
        players_count: number;
        next_session_at: string | null;
        frame: string | null;
        frame_image: string | null;
        image_url: string;
        theme: string;
    };
    kind: 'invitation' | 'player' | 'game-master';
}>();

const sessionFormat = new Intl.DateTimeFormat('fr-FR', {
    dateStyle: 'medium',
    timeStyle: 'short',
});
</script>

<template>
    <article
        class="games-card"
        :class="{ 'games-card--invitation': kind === 'invitation' }"
    >
        <div class="games-card-artwork">
            <CampaignArtwork
                :campaign-id="campaign.id"
                :image-url="campaign.image_url"
                :frame-id="campaign.frame"
                :frame-image="campaign.frame_image"
                :theme="campaign.theme"
                full-frame
            />
        </div>
        <div class="games-card-copy">
            <h3>{{ campaign.name }}</h3>
            <ul>
                <li>
                    <Dices aria-hidden="true" />
                    <span
                        >Système ·
                        {{ campaign.game_type ?? 'Non renseigné' }}</span
                    >
                </li>
                <li v-if="kind !== 'game-master'">
                    <UserRound aria-hidden="true" />
                    <span
                        >MJ ·
                        {{ campaign.game_master ?? 'Non renseigné' }}</span
                    >
                </li>
                <li v-if="kind !== 'player'">
                    <UsersRound aria-hidden="true" />
                    <span
                        >{{ campaign.players_count }}
                        {{
                            campaign.players_count === 1 ? 'joueur' : 'joueurs'
                        }}</span
                    >
                </li>
                <li v-if="kind === 'invitation' && campaign.next_session_at">
                    <CalendarDays aria-hidden="true" />
                    <span
                        >Prochaine séance ·
                        <time :datetime="campaign.next_session_at">
                            {{
                                sessionFormat.format(
                                    new Date(campaign.next_session_at),
                                )
                            }}
                        </time>
                    </span>
                </li>
            </ul>
        </div>
        <div class="games-card-actions"><slot /></div>
    </article>
</template>

<style scoped>
.games-card {
    container-type: inline-size;
    display: grid;
    grid-template-columns: minmax(0, 29%) minmax(0, 1fr) auto;
    align-items: center;
    gap: clamp(0.55rem, 1vw, 1rem);
    min-width: 0;
    padding: 0.6rem;
    border: 3px double #a8752e;
    border-radius: 0.75rem;
    background: linear-gradient(130deg, #f8e1b5b3, #fff4d7ed 50%, #f5d69fbe);
    box-shadow:
        0 2px 4px #57350826,
        inset 0 0 10px #9d5a1420;
}

.games-card--invitation {
    border: 1px solid #c6944f;
    border-radius: 0.9rem;
    box-shadow: inset 0 0 10px #9d5a141c;
}

.games-card-artwork {
    width: 100%;
    align-self: center;
    overflow: hidden;
    aspect-ratio: 2.35;
    border-radius: 0.45rem;
}

.games-card-artwork :deep(.campaign-artwork) {
    transform: scaleY(1.25);
    transform-origin: top;
}

.games-card-copy {
    overflow-wrap: anywhere;
}

h3 {
    margin-bottom: 0.25rem;
    font-size: clamp(1.05rem, 1.6vw, 1.45rem);
    line-height: 1.15;
}

.games-card--invitation h3 {
    text-transform: uppercase;
}

ul {
    display: grid;
    gap: 0.2rem;
    font-size: 0.9rem;
    line-height: 1.3;
}

li {
    display: flex;
    align-items: baseline;
    gap: 0.4rem;
}

li svg {
    width: 1rem;
    height: 1rem;
    flex: none;
    align-self: flex-start;
}

.games-card-actions {
    display: grid;
    gap: 0.4rem;
    justify-items: stretch;
}

.games-card--invitation .games-card-actions {
    padding-inline-start: 0.6rem;
    border-inline-start: 1px solid #c6944f80;
}

@container (width < 32rem) {
    .games-card-artwork {
        grid-row: 1 / span 2;
    }

    .games-card-copy,
    .games-card-actions {
        grid-column: 2 / -1;
    }

    .games-card-actions {
        justify-items: start;
    }

    .games-card--invitation .games-card-actions {
        display: flex;
        flex-wrap: wrap;
        padding-inline-start: 0;
        border-inline-start: 0;
    }
}
</style>
