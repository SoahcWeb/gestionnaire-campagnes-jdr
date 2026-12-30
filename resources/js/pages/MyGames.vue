<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    Check,
    Crown,
    Mail,
    Play,
    Plus,
    Settings,
    UsersRound,
    X,
} from '@lucide/vue';
import MyGamesCampaignCard from '@/components/MyGamesCampaignCard.vue';
import PageBanner from '@/components/PageBanner.vue';
import WorkspaceBackground from '@/components/WorkspaceBackground.vue';
import { Button } from '@/components/ui/button';
import { index, show } from '@/routes/campaigns';

type Campaign = InstanceType<typeof MyGamesCampaignCard>['$props']['campaign'];

defineProps<{
    invitations: (Campaign & { accept_url: string; decline_url: string })[];
    playerCampaigns: Campaign[];
    gameMasterCampaigns: Campaign[];
}>();

const response = useForm({});
</script>

<template>
    <Head title="Mes parties" />

    <div class="chronicles dashboard-grimoire illustrated-workspace">
        <WorkspaceBackground
            image="/images/my-games/mes-parties-background.png"
        />
        <div class="dashboard-parchment games-parchment">
            <PageBanner
                title="Mes parties"
                subtitle="Retrouvez vos invitations et vos campagnes."
            />

            <section
                class="games-invitations chronicles-card"
                aria-labelledby="games-invitations"
            >
                <h2 id="games-invitations" class="games-heading">
                    <span class="games-heading-icon"
                        ><Mail aria-hidden="true"
                    /></span>
                    Invitations reçues
                </h2>
                <div v-if="invitations.length" class="games-grid">
                    <MyGamesCampaignCard
                        v-for="invitation in invitations"
                        :key="invitation.id"
                        :campaign="invitation"
                        kind="invitation"
                    >
                        <Button
                            class="games-button"
                            :aria-label="`Accepter l’invitation à ${invitation.name}`"
                            :disabled="response.processing"
                            @click="
                                response.post(invitation.accept_url, {
                                    preserveScroll: true,
                                })
                            "
                        >
                            <Check aria-hidden="true" /> Accepter
                        </Button>
                        <Button
                            class="games-button games-button--outline"
                            :aria-label="`Refuser l’invitation à ${invitation.name}`"
                            :disabled="response.processing"
                            @click="
                                response.delete(invitation.decline_url, {
                                    preserveScroll: true,
                                })
                            "
                        >
                            <X aria-hidden="true" /> Refuser
                        </Button>
                    </MyGamesCampaignCard>
                </div>
                <p v-else class="chronicles-empty games-empty">
                    Vous n’avez aucune invitation en attente.
                </p>
            </section>

            <div class="games-grid games-roles">
                <section aria-labelledby="games-player">
                    <h2 id="games-player" class="games-heading">
                        <span class="games-heading-icon"
                            ><UsersRound aria-hidden="true"
                        /></span>
                        En tant que joueur
                    </h2>
                    <div v-if="playerCampaigns.length" class="games-list">
                        <MyGamesCampaignCard
                            v-for="campaign in playerCampaigns"
                            :key="campaign.id"
                            :campaign="campaign"
                            kind="player"
                        >
                            <Button as-child class="games-button">
                                <Link
                                    :href="show(campaign.id)"
                                    :aria-label="`Voir la campagne ${campaign.name}`"
                                    ><Play aria-hidden="true" /> Voir la
                                    campagne</Link
                                >
                            </Button>
                        </MyGamesCampaignCard>
                    </div>
                    <p v-else class="chronicles-empty games-empty">
                        Vous ne participez encore à aucune campagne en tant que
                        joueur.
                    </p>
                </section>

                <section aria-labelledby="games-master">
                    <h2 id="games-master" class="games-heading">
                        <span class="games-heading-icon"
                            ><Crown aria-hidden="true"
                        /></span>
                        En tant que maître du jeu
                    </h2>
                    <div v-if="gameMasterCampaigns.length" class="games-list">
                        <MyGamesCampaignCard
                            v-for="campaign in gameMasterCampaigns"
                            :key="campaign.id"
                            :campaign="campaign"
                            kind="game-master"
                        >
                            <Button as-child class="games-button">
                                <Link
                                    :href="show(campaign.id)"
                                    :aria-label="`Gérer la campagne ${campaign.name}`"
                                    ><Settings aria-hidden="true" /> Gérer la
                                    campagne</Link
                                >
                            </Button>
                        </MyGamesCampaignCard>
                    </div>
                    <div v-else class="chronicles-empty games-empty">
                        <p>Vous ne menez encore aucune campagne.</p>
                        <Button as-child class="games-button">
                            <Link :href="`${index.url()}#create-heading`"
                                ><Plus aria-hidden="true" /> Créer une
                                campagne</Link
                            >
                        </Button>
                    </div>
                </section>
            </div>
        </div>
    </div>
</template>

<style scoped>
.games-parchment {
    container-type: inline-size;
    min-height: 100%;
    background: #ffe8bc36;
    padding-inline: clamp(0.65rem, 1.7vw, 1.75rem);
}

.games-invitations {
    padding: clamp(0.6rem, 1vw, 1rem);
    border: 4px double #976222;
    background: linear-gradient(140deg, #f5d69bc9, #fff1d2e8 45%, #f4d49cc4);
    box-shadow:
        0 3px 6px #57350842,
        inset 0 0 14px #9d5a1438;
}

.games-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: clamp(0.65rem, 1.5vw, 1.5rem);
}

.games-roles {
    margin-top: clamp(1rem, 2vw, 1.75rem);
    gap: clamp(1rem, 2vw, 2rem);
}

.games-list {
    display: grid;
    gap: 0.75rem;
}

.games-heading {
    display: flex;
    align-items: center;
    gap: clamp(0.45rem, 1vw, 0.9rem);
    margin: 0 0 0.65rem;
    font-size: clamp(1.12rem, 2vw, 1.8rem);
    line-height: 1.15;
}

.games-heading::after,
.games-invitations .games-heading::before {
    content: '';
    height: 1px;
    background: #9c671e;
}

.games-heading::after {
    flex: 1;
}

.games-invitations .games-heading {
    justify-content: center;
}

.games-invitations .games-heading::before,
.games-invitations .games-heading::after {
    flex: 0 1 7rem;
}

.games-heading-icon {
    display: grid;
    flex: none;
    place-items: center;
    width: clamp(1.8rem, 3vw, 2.6rem);
    aspect-ratio: 1;
    border: 2px solid #be9047;
    border-radius: 0.65rem;
    background: #0c2437;
    color: #ffcd6a;
}

.games-heading-icon svg {
    width: 65%;
    height: 65%;
}

.games-button {
    height: auto;
    min-height: 2.1rem;
    padding: 0.35rem 0.6rem;
    border: 1px solid #a76f26;
    background: linear-gradient(#16374e, #061722);
    color: #fff3da;
    white-space: normal;
    text-align: center;
}

.games-button:hover {
    background: #24465b;
    color: #fff3da;
}

.games-button svg {
    color: #ffd078;
}

.games-button--outline {
    background: #f9e3b8;
    color: #30200f;
}

.games-button--outline:hover {
    background: #efcf97;
    color: #30200f;
}

.games-button--outline svg {
    color: inherit;
}

.games-empty {
    display: grid;
    justify-items: center;
    gap: 0.65rem;
    background: #fff2d6e8;
    text-align: center;
}

@container (width < 43rem) {
    .games-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
