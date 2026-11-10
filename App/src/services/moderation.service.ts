import ApiService from "@/services/api.service";
import { RoomLog } from "@/entities/RoomLog";
import urlJoin from "url-join";
import store from "@/store";
import { PlayerInfo } from "@/entities/PlayerInfo";
import { Message } from "@/entities/Message";
import { Channel, ChannelScope } from "@/entities/Channel";
import { ModerationViewPlayer } from "@/entities/ModerationViewPlayer";
import { Player } from "@/entities/Player";
import { ModerationSanction } from "@/entities/ModerationSanction";
import { ContactablePlayer } from "@/entities/ContactablePlayer";
import { AxiosResponse, AxiosRequestConfig } from "axios";
import { toArray } from "@/utils/toArray";

type RoomLogGroup = {
    day: string;
    cycle: string;
    roomLogs: RoomLog[];
};

const API_URL = import.meta.env.VITE_APP_API_URL as string;

const CHANNEL_ENDPOINT = urlJoin(API_URL, "channels");
const CHANNEL_CONTROLLER_ENDPOINT = urlJoin(API_URL, "channel");
const MESSAGES_ENDPOINT = urlJoin(API_URL, "messages");
const MODERATION_ENDPOINT = urlJoin(API_URL, "moderation");
const PLAYER_INFO_ENDPOINT = urlJoin(API_URL, "player_infos");
const ROOM_LOG_ENDPOINT = urlJoin(API_URL, "room_logs");

const ModerationService = {
    applySanctionToPlayer: async(player: Player, sanctionName: string, params: URLSearchParams): Promise<void> => {
        if (sanctionName === 'quarantine_player' || sanctionName === 'quarantine_ban') {
            ModerationService.quarantinePlayer(player.id, params)
                .then(() => {
                    this.loadData();
                })
                .catch((error) => {
                    console.error(error);
                });
        }
        if (sanctionName === 'ban_user' || sanctionName === 'quarantine_ban') {
            ModerationService.banUser(player.user.id, params)
                .then(() => {
                    this.loadData();
                })
                .catch((error) => {
                    console.error(error);
                });
        }
        if (sanctionName === 'warning') {
            ModerationService.warnUser(player.user.id, params)
                .then(() => {
                    this.loadData();
                })
                .catch((error) => {
                    console.error(error);
                });
        }
    },
    banUser: async(userId: integer, params: URLSearchParams): Promise<AxiosResponse> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.post(MODERATION_ENDPOINT + '/ban-user/' + userId+ '?' + params.toString());
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    banAllUsers: async(params: { userUuids: string[], reason: string, message: string, durationDays: number | null, byIp: boolean }): Promise<AxiosResponse> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.post(MODERATION_ENDPOINT + '/ban-all-users', params);
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    getChannelMessages: async(channel: Channel, filters: { startDate?: string, endDate?: string, messageContent?: string, author?: string } ): Promise<Message[]> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });

        const noThread = filters.author !== undefined || filters.messageContent !== undefined;

        const queryParameters = `pagination=false&channel.id=${channel.id}`
            + (filters.startDate ? `&updatedAt[after]=${encodeURIComponent(filters.startDate)}` : '')
            + (filters.endDate ? `&updatedAt[before]=${encodeURIComponent(filters.endDate)}` : '')
            + (filters.messageContent ? `&message=${encodeURIComponent(filters.messageContent)}` : '')
            + (filters.author ? `&author.characterConfig.characterName=${encodeURIComponent(filters.author)}` : '')
            + (noThread === false ? `&exists[parent]=false` : '')
            + '&order[updatedAt]=desc';

        const messages : Message[] = [];

        await ApiService.get(`${MESSAGES_ENDPOINT}?${queryParameters}`).then((response) => {
            return response.data['hydra:member']
                .filter((messageData: object) => {
                    return messageData.hasOwnProperty('message');
                })

                .forEach((messageData: object) => {
                    const m = new Message().load(messageData);
                    messages.push(m);

                    if(noThread){
                    m.children = [];
                    }
                });
        });


        await store.dispatch('gameConfig/setLoading', { loading: false });

        return messages;
    },
    getModerationViewPlayer: async(playerId: number): Promise<AxiosResponse> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.get(MODERATION_ENDPOINT + '/view-player/' + playerId);
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    getPlayerDaedalusChannelByScope: async(shipId : integer, scope: ChannelScope): Promise<Channel> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const channels = await ApiService.get(`${CHANNEL_ENDPOINT}?daedalusInfo.id=${shipId}&scope=${scope}`).then((response) => {

            return response.data['hydra:member'].map((channelData) => {
                 return new Channel().load(channelData);
            });
        });
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return channels[0] as Channel;
    },
    getPlayerPrivateChannels: async(player: ModerationViewPlayer): Promise<Channel[]> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const channels = await ApiService.get(`${CHANNEL_ENDPOINT}?pagination=false&scope=private&participants.participant.id=${player.id}`).then((response) => {
            return response.data['hydra:member'].map((channelData) => {
                return new Channel().load(channelData);
            });
        });

        await store.dispatch('gameConfig/setLoading', { loading: false });

        return channels;
    },
    getPrivateChannelsByDaedalus: async(shipId : integer): Promise<Channel[]> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const channels = await ApiService.get(urlJoin(CHANNEL_CONTROLLER_ENDPOINT, 'private-channels', String(shipId))).then((response) => {
            return response.data.map((data) => {return new Channel().load(data)});
        });

        await store.dispatch('gameConfig/setLoading', { loading: false });

        return channels;
    },
    getPlayerInfoList: async(params: AxiosRequestConfig | undefined): Promise<AxiosResponse> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });

        const response = await ApiService.get(PLAYER_INFO_ENDPOINT, params);
        const playerInfos = [];
        for (const data of response.data['hydra:member']) {
            if (data) {
                playerInfos.push(new PlayerInfo().load(data));
            }
        }
        response.data['hydra:member'] = playerInfos;

        await store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    getLogs: async(
        day: integer | null,
        cycle: integer | null,
        playerId: number | null,
        content?: string,
        place?: string,
        daedalusId?: string,
        ignoreNoise : boolean = false
    ): Promise<{ data: RoomLogGroup[] }> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const queryParameters = `pagination=false`
            + (playerId ? `&playerInfo.id=${playerId}` : '')
            + (day ? `&day=${day}` : '')
            + (cycle ? `&cycle=${cycle}` : '')
            + (content ? `&log=${content}` : '')
            + (place ? `&place=${place}` : '')
            + (daedalusId ? `&daedalusInfo.id=${daedalusId}` : ''
            );
        const response = await ApiService.get(`${ROOM_LOG_ENDPOINT}?${queryParameters}`);

        const roomLogs: RoomLog[] = [];
        response.data['hydra:member'].forEach((logData) => {
            const roomLog = (new RoomLog()).load(logData);
            if(ignoreNoise == false || roomLog.canBeHidden == false)
            {
                roomLogs.push(roomLog);
            }
        });

        const days = new Set(roomLogs.map((log) => log.day));

        const logs: RoomLogGroup[] = [];
        days.forEach((day) => {
            const cycles = new Set(roomLogs.filter((log) => log.day === day).map((log) => log.cycle));
            cycles.forEach((cycle) => {
                const roomLogsForCycle = roomLogs.filter((log) => log.day === day && log.cycle === cycle);
                logs.push({
                    "day": day,
                    "cycle": cycle,
                    "roomLogs": roomLogsForCycle.reverse()
                });
            });
        });

        await store.dispatch('gameConfig/setLoading', { loading: false });

        return { "data": logs };
    },
    editClosedPlayerEndMessage: async(playerId: number, params: URLSearchParams): Promise<AxiosResponse> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.post(MODERATION_ENDPOINT + '/edit-closed-player-end-message/' + playerId+ '?' + params.toString());
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    hideClosedPlayerEndMessage: async(playerId: number, params: URLSearchParams): Promise<AxiosResponse> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.post(MODERATION_ENDPOINT + '/hide-closed-player-end-message/' + playerId+ '?' + params.toString());
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    deleteMessage: async(messageId: number, params: URLSearchParams): Promise<AxiosResponse> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.post(MODERATION_ENDPOINT + '/delete-message/' + messageId+ '?' + params.toString());
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    quarantinePlayer: async(playerId: number, params: URLSearchParams): Promise<AxiosResponse> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.post(MODERATION_ENDPOINT + '/quarantine-player/' + playerId + '?' + params.toString());
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    warnUser: async(userId: number, params: URLSearchParams): Promise<AxiosResponse> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.post(MODERATION_ENDPOINT + '/warn-user/' + userId + '?' + params.toString());
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    suspendSanction: async(sanctionId: number): Promise<AxiosResponse> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.patch(MODERATION_ENDPOINT + '/suspend-sanction/' + sanctionId);
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    removeSanction: async(sanctionId: number): Promise<AxiosResponse> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.post(MODERATION_ENDPOINT + '/remove-sanction/' + sanctionId);
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    reportClosedPlayer: async(playerId: number, params: URLSearchParams): Promise<AxiosResponse> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.post(MODERATION_ENDPOINT + '/report-closed-player/' + playerId + '?' + params.toString());
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    reportMessage: async(messageId: number, params: URLSearchParams): Promise<AxiosResponse> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.post(MODERATION_ENDPOINT + '/report-message/' + messageId + '?' + params.toString());
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    reportLog: async(logId: number, params: URLSearchParams): Promise<AxiosResponse> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.post(MODERATION_ENDPOINT + '/report-log/' + logId + '?' + params.toString());
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    reportCommanderMission: async(missionId: number, params: URLSearchParams): Promise<AxiosResponse> => {
        store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.post(urlJoin(MODERATION_ENDPOINT, 'report-commander-mission', String(missionId)) + '?' + params.toString());
        store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    reportComManagerAnnouncement: async(announcementId: number, params: URLSearchParams): Promise<AxiosResponse> => {
        store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.post(urlJoin(MODERATION_ENDPOINT, 'report-com-manager-announcement', String(announcementId)) + '?' + params.toString());
        store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    loadReportablePlayers: async (): Promise<ContactablePlayer[]> => {
        const playersData = await ApiService.get(MODERATION_ENDPOINT + '/reportable');

        const players: ContactablePlayer[] = [];
        if (playersData.data) {
            toArray(playersData.data).forEach((data) => {
                players.push((new ContactablePlayer()).load(data));
            });
        }
        return players;
    },
    archiveReport: async(sanctionId: number, params: URLSearchParams): Promise<AxiosResponse> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.patch(MODERATION_ENDPOINT + '/archive-report/' + sanctionId + '?' + params.toString());
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return response;
    },
    getUserActiveBansAndWarnings: async(userId: integer): Promise<ModerationSanction[]> => {
        await store.dispatch('gameConfig/setLoading', { loading: true });
        const response = await ApiService.get(
            urlJoin(MODERATION_ENDPOINT, String(userId), 'active-bans-and-warnings')
        ).then((response) => {
            return response.data;
        }).catch(async (error) => {
            console.error(error);
            await store.dispatch('error/setError', { error: error });
            await store.dispatch('gameConfig/setLoading', { loading: false });
            return [];
        });

        const sanctions = response.map((sanctionData) => {
            return (new ModerationSanction()).load(sanctionData);
        });
        await store.dispatch('gameConfig/setLoading', { loading: false });

        return sanctions;
    },
    reloadMessageWithAllChildren: async (message: Message): Promise<void> => {
        const newMessage = await ApiService.get(urlJoin(MODERATION_ENDPOINT, String(message.id), 'single-message'));
        message.load(newMessage.data);
    }
};

export default ModerationService;
