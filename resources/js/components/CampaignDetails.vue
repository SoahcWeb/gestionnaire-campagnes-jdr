<script setup lang="ts">
defineProps<{
    campaign: { game_type?: string | null; status?: string | null };
    role?: string | null;
}>();
</script>

<template>
    <dl
        v-if="campaign.game_type || campaign.status || role"
        class="chronicles-details"
    >
        <div v-if="campaign.game_type">
            <dt>Type de jeu</dt>
            <dd>{{ campaign.game_type }}</dd>
        </div>
        <div v-if="campaign.status">
            <dt>Statut</dt>
            <dd>
                {{
                    campaign.status === 'active'
                        ? 'Active'
                        : campaign.status === 'archived'
                          ? 'Archivée'
                          : campaign.status
                }}
            </dd>
        </div>
        <div v-if="role">
            <dt>Votre rôle</dt>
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
    </dl>
</template>
