<script setup lang="ts">
import { Crown, Dices, Users } from '@lucide/vue';

defineProps<{
    campaign: { game_type?: string | null; status?: string | null };
    role?: string | null;
    playerCount?: number;
}>();
</script>

<template>
    <dl
        v-if="
            campaign.game_type ||
            campaign.status ||
            role ||
            playerCount !== undefined
        "
        class="chronicles-details"
    >
        <div v-if="campaign.game_type || playerCount !== undefined">
            <dt>
                <Dices v-if="playerCount !== undefined" aria-hidden="true" />
                <span>Système de jeu</span>
            </dt>
            <dd>{{ campaign.game_type || 'Non renseigné' }}</dd>
        </div>
        <div v-if="campaign.status">
            <dt>Statut</dt>
            <dd>{{ campaign.status }}</dd>
        </div>
        <div v-if="role">
            <dt>
                <Crown v-if="playerCount !== undefined" aria-hidden="true" />
                <span>Votre rôle</span>
            </dt>
            <dd>
                {{
                    role === 'game_master'
                        ? 'Maître de jeu'
                        : role === 'player'
                          ? 'Joueur'
                          : role
                }}
            </dd>
        </div>
        <div v-if="playerCount !== undefined">
            <dt>
                <Users aria-hidden="true" />
                <span>Joueurs</span>
            </dt>
            <dd>{{ playerCount }}</dd>
        </div>
    </dl>
</template>
