<template>
    <div class="character-activity-wrapper">
        <ProfilePanel class="character-activity" :title="$t('userProfile.characterActivity.title')">
            <div v-if="characterActivity.length > 0" class="characters">
                <li
                    v-for="activity in characterActivity"
                    :key="activity.character"
                    class="character"
                >
                    <div class="character-header">
                        <img class="char-head" :src="characterHead(activity.character)">
                        <span class="char-name">{{ characterEnum[activity.character]?.name ?? activity.character }}</span>
                    </div>
                    <div class="stats">
                        <span>{{ $t('userProfile.characterActivity.ships', { count: activity.ships }) }}</span>
                        <span>{{ $t('userProfile.characterActivity.cycles', { count: activity.cycles }) }}</span>
                    </div>
                    <div class="skills">
                        <Tippy
                            v-for="skill in activity.skills"
                            :key="skill.key"
                            tag="span"
                            class="skill"
                            :class="{ unpicked: skill.count === 0 }"
                        >
                            <img
                                width=18
                                height=18
                                :src="skillIcon(skill.key)"
                                :alt="skill.name"
                            >
                            <span v-if="skill.count > 0" class="skill-count">{{ skill.count }}</span>
                            <template #content>{{ skill.name }}</template>
                        </Tippy>
                    </div>
                </li>
            </div>
            <p v-else class="empty">{{ $t('userProfile.characterActivity.empty') }}</p>
        </ProfilePanel>
    </div>
</template>

<script setup lang="ts">
import ProfilePanel from '@/components/User/ProfilePanel.vue';
import { CharacterActivity } from '@/features/userProfile/models';
import { CharacterEnum, characterEnum } from '@/enums/character';
import { SkillIconRecord } from '@/enums/skill.enum';
import { getImgUrl } from '@/utils/getImgUrl';
import { computed, onMounted, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useStore } from 'vuex';
import { Tippy } from 'vue-tippy';

const route = useRoute();
const store = useStore();

const language = computed((): string => store.getters['locale/currentLocale']);
const characterActivity = computed((): CharacterActivity[] => store.getters['userProfile/characterActivity']);

function characterHead(character: string): string {
    return character === CharacterEnum.MUSH ? getImgUrl('status/berzerk.png') : characterEnum[character]?.head ?? '';
}

function skillIcon(skill: string): string {
    return SkillIconRecord[skill]?.icon ?? getImgUrl('skills/human/beta_human.png');
}

function loadData(): void {
    store.dispatch('userProfile/loadCharacterActivity', {
        userId: route.params.userId as string,
        language: language.value
    });
}

onMounted(() => loadData());
watch(language, () => loadData());
watch(route, () => loadData());
</script>

<style lang="scss" scoped>
.character-activity-wrapper {
    position: relative;
    flex: 0 0 450px;
    padding-top: 15px;

    @media screen and (max-width: $breakpoint-desktop-m) {
        flex: 0 0 100%;
    }

    .character-activity {
        max-width: 100%;
        max-height: 510px;

        .characters {
            margin: 0;
            padding: 0;
            overflow-y: auto;
            list-style: none;

            .character {
                display: grid;
                grid-template-columns: 6em 5em 1fr;
                align-items: center;
                column-gap: .3em;
                padding: .4em 1em;
                border-bottom: 1px solid rgba(255, 255, 255, .08);

                &:last-child { border-bottom: none; }

                .character-header {
                    flex-direction: row;
                    align-items: center;
                    gap: .4em;
                    min-width: 0;

                    .char-head {
                        filter: drop-shadow(0 0 0.5px #fff) drop-shadow(0 0 0.5px #fff);
                    }

                    .char-name {
                        overflow: hidden;
                        font-weight: bold;
                        white-space: nowrap;
                        text-overflow: ellipsis;
                    }
                }

                .stats {
                    font-size: .9em;
                    line-height: 1.2;
                    opacity: .8;
                    white-space: nowrap;
                }

                .skills {
                    flex-direction: row;
                    flex-wrap: wrap;
                    gap: .4em;

                    .skill {
                        position: relative;
                        display: inline-flex;

                        &.unpicked {
                            opacity: .35;
                            filter: grayscale(1);
                        }

                        .skill-count {
                            @include icon-count;
                        }
                    }
                }
            }
        }

        .empty {
            margin: 0;
            padding: 1em;
            text-align: center;
            font-style: italic;
            opacity: .8;
        }
    }
}
</style>
