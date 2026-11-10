<template>
    <span class="more-info" v-if="characters.length > 0 && !displayedCharacter">
        {{ $t('charSelection.moreInfo') }}
    </span>

    <div class="char-selection">
        <section
            v-for="(character, key) in characters"
            :key="key"
            class="char"
            :data-testid="`character-${character.key}`"
            @click="displayedCharacter = character"
        >
            <div class="header">
                <p class="level">{{ character.level }}</p>
                <h2 class="name">
                    {{ character.name }}
                    <GoToCharacterBiographyButton :character="character"/>
                </h2>
            </div>
            <div :class="{ 'portrait' : 1, 'portrait-dimmed': !character.available }">
                <img :src="characterPortrait(character)">
            </div>
            <div :class="{ 'body' : 1, 'body-dimmed': !character.available }">
                <img :src="characterBody(character)">
            </div>
        </section>
        <section
            v-if="characters.length > 0"
            class="char random-char"
            data-testid="random-character"
            @click="displayedCharacter = RANDOM_CHARACTER"
        >
            <div class="header">
                <p class="level">?</p>
                <h2 class="name">{{ $t('charSelection.randomCharacter') }}</h2>
            </div>
            <div class="portrait">
                <div class="unknown-portrait"/>
            </div>
            <div class="body unknown-body"/>
        </section>
    </div>

    <div class="char-details" ref="charDetailsRef" v-if="displayedCharacter">
        <span
            v-if="isRandomCharacterDisplayed"
            class="choice"
            v-html="formatText($t('charSelection.youChooseRandom'))"
        />
        <span
            v-else-if="displayedCharacter.available"
            class="choice"
            v-html="formatText($t('charSelection.youChoose', {characterKey: displayedCharacter.key, characterName: characterCompleteName(displayedCharacter)}))"
        />
        <span
            v-else
            :class="{ 'choice': 1, disabled: !displayedCharacter.available}"
            v-html="formatText($t('charSelection.youCantChoose', {characterKey: displayedCharacter.key, characterName: characterCompleteName(displayedCharacter)}))"
        />
        <div class="traits-wrapper" v-if="isRandomCharacterDisplayed || displayedCharacter.traits.length > 0">
            <h1>{{ $t('charSelection.traits') }}</h1>
            <div class="traits">
                <span v-if="isRandomCharacterDisplayed" class="trait unknown">?</span>
                <template v-else>
                    <Tippy
                        tag="span"
                        class="trait"
                        trigger="mouseenter focus click"
                        v-for="trait in displayedCharacter.traits"
                        :key="trait.key"
                    >
                        <img :src="traitIcon(trait.key)" :alt="trait.name">
                        {{ trait.name }}
                        <template #content>
                            <h1 v-html="formatText(trait.name)"/>
                            <p v-html="formatText(trait.description)"/>
                        </template>
                    </Tippy>
                </template>
            </div>
        </div>
        <div class="skills-wrapper">
            <h1>{{ $t('charSelection.skills') }}</h1>
            <div class="skills">
                <span v-if="isRandomCharacterDisplayed" class="skill unknown">?</span>
                <template v-else>
                    <Tippy
                        tag="span"
                        class="skill"
                        trigger="mouseenter focus click"
                        v-for="skill in displayedCharacter.skills"
                        :key="skill.name"
                    >
                        <img :src="skillIcon(skill.key)" :alt="skill.name">
                        {{ skill.name }}
                        <template #content>
                            <h1 v-html="formatText(skill.name)"/>
                            <p v-html="formatText(skill.description)"/>
                        </template>
                    </Tippy>
                </template>
            </div>
        </div>
        <div class="description">
            <span v-if="isRandomCharacterDisplayed">
                {{ $t('charSelection.randomCharacterDescription') }}
            </span>
            <span v-else>
                {{ displayedCharacter?.abstract }}
                <router-link class="link" :to="`biography/${displayedCharacter?.key}`">
                    <img class="book" :src="getImgUrl('ui_icons/book.png')" alt="biography"/>
                    {{ $t('biography.readCharacterBiography', {characterName: displayedCharacter?.name}) }}
                </router-link>
            </span>
        </div>
        <a
            :class="{ 'start': 1, disabled: !displayedCharacter.available}"
            href="#"
            data-testid="start-game"
            :aria-disabled="!displayedCharacter.available"
            :tabindex="displayedCharacter.available ? undefined : -1"
            @click.prevent="startGame(displayedCharacter)">
            <img
                v-if="boardedShip"
                :src="boardedShip.flag"
                :alt="boardedShip.name"
                class="flag-icon"
            />
            <span>{{ $t("charSelection.startGame") }}</span>
        </a>
    </div>
</template>

<script setup lang="ts">
import {computed, onBeforeUnmount, onMounted, ref} from "vue";
import {useStore} from "vuex";
import {characterEnum} from "@/enums/character";
import {getImgUrl} from "@/utils/getImgUrl";
import {formatText} from "@/utils/formatText";
import {SkillIconRecord} from "@/enums/skill.enum";
import {statusPlayerEnum} from "@/enums/status.player.enum";
import GoToCharacterBiographyButton from "@/components/Game/GoToCharacterBiographyButton.vue";
import {isRandomCharacter, RANDOM_CHARACTER, SelectableCharacter, Ship} from "./models";

const store = useStore();

const displayedCharacter = ref<SelectableCharacter | null>(null);
const charDetailsRef = ref<HTMLElement | null>(null);

const characters = computed<SelectableCharacter[]>(() => store.getters['gameSelection/characters']);
const isRandomCharacterDisplayed = computed<boolean>(() => {
    return displayedCharacter.value !== null && isRandomCharacter(displayedCharacter.value);
});
const boardedShip = computed<Ship | undefined>(() => {
    return store.getters['gameSelection/ships'].find((ship: Ship) => ship.language === store.getters['gameSelection/boardedShip']);
});

const characterPortrait = (character: SelectableCharacter): string => {
    return characterEnum[character.key] ? characterEnum[character.key].portrait : getImgUrl('items/todo.png');
};

const characterBody = (character: SelectableCharacter): string => {
    return characterEnum[character.key] ? characterEnum[character.key].body : getImgUrl('items/todo.png');
};

const characterCompleteName = (character: SelectableCharacter): string => {
    return characterEnum[character.key] ? characterEnum[character.key].completeName : 'Unknown';
};

const skillIcon = (skill: string): string => {
    return SkillIconRecord[skill]?.icon ?? getImgUrl('skills/human/beta_human.png');
};

const traitIcon = (trait: string): string => {
    return statusPlayerEnum[trait]?.icon ?? getImgUrl('infoalert.png');
};

const startGame = (character: SelectableCharacter) => {
    return store.dispatch('gameSelection/startGame', {userId: store.getters['auth/getUserInfo'].userId, character});
};

const deselectOnClickOutside = (event: MouseEvent) => {
    const target = event.target as HTMLElement;

    if (displayedCharacter.value === null || charDetailsRef.value?.contains(target) || target.closest('.char')) {
        return;
    }

    displayedCharacter.value = null;
};

onMounted(() => document.addEventListener('click', deselectOnClickOutside));
onBeforeUnmount(() => document.removeEventListener('click', deselectOnClickOutside));
</script>

<style lang="scss" scoped>
.more-info {
    font-style: italic;
    text-align: center;
}

.char-selection {
    flex-flow: row wrap;
    justify-content: space-around;
    gap: 6px;
    row-gap: 24px;
    margin-top: 1em;

    .char {
        cursor: pointer;
        box-shadow: 0 0 6px -6px #0f0f43;
        transition: all .15s;

        .header {
            flex-direction: row;
            min-height: 33px;
            margin-bottom: -1px;
            @include corner-bezel(12px, 0);

            @media screen and (max-width: $breakpoint-desktop-m) {
                min-height: 28px;
                @include corner-bezel(10px, 0);
            }

            @media screen and (max-width: $breakpoint-desktop-s) {
                min-height: 22px;
                @include corner-bezel(7px, 0);
            }

            .level {
                width: 33px;
                margin: 0 0 1px;
                padding-top: .15em;
                font-family: $font-days-one;
                font-size: 1.65em;
                text-align: center;
                background: rgba(54, 76, 148, 0.3);

                @media screen and (max-width: $breakpoint-desktop-m) {
                    width: 28px;
                    font-size: 1.35em;
                }

                @media screen and (max-width: $breakpoint-desktop-s) {
                    width: 22px;
                    font-size: 1.05em;
                }
            }

            .name {
                margin: auto auto auto .5em;
                font-size: 1.1em;
                line-height: 1em;
                font-weight: 700;
                letter-spacing: .02em;
                text-transform: uppercase;

                @media screen and (max-width: $breakpoint-desktop-m) {
                    font-size: 1em;
                }

                @media screen and (max-width: $breakpoint-desktop-s) {
                    font-size: 0.8em;
                    margin: auto auto auto .2em;

                    :deep(.book) {
                        margin-bottom: 2px;
                        width: 12px;
                    }
                }
            }
        }

        .portrait {
            width: 100%;
            padding: 10px;
            background: rgba(54, 76, 148, 0.3);

            @media screen and (max-width: $breakpoint-desktop-m) {
                position: relative;
                overflow: hidden;
                align-items: center;
                width: 140px;
                height: 200px;
                text-align: center;
                cursor: pointer;
            }

            @media screen and (max-width: $breakpoint-desktop-s) {
                width: 90px;
                height: 128px;

                img {
                    width: 130px;
                }
            }

            &.portrait-dimmed {
                filter: grayscale(100%);
            }

            .unknown-portrait {
                align-items: center;
                justify-content: center;
                width: 212px;
                height: 300px;
                background: url("/src/assets/images/char/portrait/random_portrait.jpg") center / cover no-repeat;

                @media screen and (max-width: $breakpoint-desktop-m) {
                    width: 100%;
                    height: 100%;
                }

                &::before {
                    content: "?";
                    font-family: $font-days-one;
                    font-size: 8em;
                    color: rgba(255, 255, 255, 0.85);
                    text-shadow: 0 0 6px rgba(57, 101, 251, 0.5), 0 2px 4px black;

                    @media screen and (max-width: $breakpoint-desktop-m) {
                        font-size: 6em;
                    }

                    @media screen and (max-width: $breakpoint-desktop-s) {
                        font-size: 4em;
                    }
                }
            }
        }


        .body {
            position: relative;
            align-items: center;
            justify-content: flex-end;
            padding: 10px;
            padding-left: calc(100% - 20px);
            height: 30px;
            background: rgba(54, 76, 148, 0.3);

            @media screen and (max-width: $breakpoint-desktop-s) {
                display: none;
            }

            &::after {
                content: "";
                position: relative;
                transform: translate(-17px, 0);
                min-width: 39px;
                min-height: 21px;
                background: url("/src/assets/images/figure.png") center no-repeat;
            }

            img {
                transform: translate(-18px, 8px);
                z-index: 2;
            }

            &.body-dimmed {
                filter: grayscale(100%);
            }

            &.unknown-body::before {
                content: "?";
                position: relative;
                margin: 0 0 5px 2px;
                z-index: 2;
                transform: translate(-18px, 8px);
                font-family: $font-days-one;
                font-size: 1.6em;
                line-height: 1;
                color: rgba(255, 255, 255, 0.85);
                text-shadow: 0 0 3px rgba(57, 101, 251, 0.5), 0 1px 2px black;
            }
        }


        &:hover, &:focus, &:active {
            transform: translateY(-8px);
            box-shadow: 0 9px 6px -6px #0f0f43;
        }
    }
}

.char-details {
    position: sticky;
    bottom: 0;
    z-index: 2;
    align-items: center;
    padding: 1em;
    margin-top: 2em;
    background: rgba(15, 20, 60, 0.94);
    box-shadow: 0 -4px 16px rgba(0, 0, 0, 0.7);


    @media screen and (max-width: $breakpoint-desktop-s) {
        margin: 2em -20px auto -20px;
    }

    .choice {
        text-align: center;

        :deep(strong) { color: #01c3df; }
        &.disabled:deep(strong) { color: #ff4059;}

        :deep(img) {
            vertical-align: -0.15em;
            filter: drop-shadow(0 0 0.5px #fff) drop-shadow(0 0 0.5px #fff);
        }
    }

    .skills-wrapper, .traits-wrapper {
        position: relative;
        margin-top: 0.5em;
        padding: 0 .8em .5em;
        border-radius: 3px;
        border: 1px solid;
        width: 100%;
        flex: 1;

        h1 {
            display: flex;
            flex-direction: row;
            align-self: center;
            align-items: center;
            margin: 0 2em;
            padding: .1em 2em .2em;
            min-height: 22px;
            font-size: .9em;
            letter-spacing: .03em;
            font-weight: 400;
            font-variant: small-caps;
            text-shadow: 0 0 4px black, 0 0 4px black;
            clip-path: polygon(0 0, 100% 0, 100% 0, 100% calc(100% - 22px), calc(100% - 22px) 100%, 22px 100%, 0 calc(100% - 22px), 0 0);
        }

        .skills, .traits {
            flex-flow: row wrap;
            justify-content: center;
            gap: 1em;
            margin-top: 0.5em;
            border-radius: 5px;

            .skill, .trait {
                display: inline-flex;
                flex-wrap: nowrap;
                align-items: center;
                gap: 3px;
                font-size: 1em;

                img {
                    width: 20px;
                    height: 20px;
                }

                &.unknown {
                    font-family: $font-days-one;
                    font-size: 1.3em;
                }
            }
        }
    }

    .skills-wrapper {
        border-color: #3965fb;
        box-shadow: 0 0 0 1px #191a4c, 0 8px 8px -5px #000000d9, 0 0 5px 1px #3965fbb3;
        background: rgba(23, 68, 142, 0.4);

        h1 {
            color: #f6d70a;
            background: #2d2f89;
        }
    }

    .traits-wrapper {
        border-color: #fb3993;
        box-shadow: 0 0 0 1px #4d1a33, 0 8px 8px -5px #000000d9, 0 0 5px 1px #fb3993b3;
        background: rgba(210, 71, 129, 0.3);

        h1 {
            color: #f6d70a;
            background: #892d5b;
        }
    }

    .description {
        margin-top: 1em;

        .link {
            color: $green;
            text-decoration: none;
            text-wrap: nowrap;

            &:hover, &:focus, &:active {
                color: white;
            }
        }
    }

    a.start {
        display: flex;
        justify-content: center;
        align-items: center;
        height: 40px;
        margin-top: 1em;
        color: white;
        font-size: 1.3em;
        font-weight: 700;
        letter-spacing: .03em;
        text-decoration: none;
        font-variant: small-caps;
        text-align: center;
        background: transparent url('/src/assets/images/big-button-center.png') center repeat-x;
        text-shadow: 0 0 5px black, 0 1px 2px black;

        &::before {
            transform: translateX(-35px)
        }

        &::after {
            transform: translateX(35px) scaleX(-1)
        }

        &:hover, &:focus, &:active {
            filter: brightness(1.2) saturate(80%);
        }

        &::before, &::after {
            content: "";
            width: 36px;
            height: 100%;
            background: transparent url('/src/assets/images/big-button-side.png') center no-repeat;
        }

        &.disabled {
            filter: grayscale(1);
            pointer-events: none;
        }

        .flag-icon {
            margin-right: .5em;
            margin-bottom: 4px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.6);
        }

        span {
            margin-bottom: 5px;
        }
    }
}
</style>
