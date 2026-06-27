import { IMessageComposer } from '../../../../../api';

export class CreateFlatMessageComposer implements IMessageComposer<ConstructorParameters<typeof CreateFlatMessageComposer>>
{
    private _data: ConstructorParameters<typeof CreateFlatMessageComposer>;

    constructor(roomName: string, roomDesc: string, modelName: string, categoryId: number, maxVisitors: number, tradeType: number, scOnly: boolean = false)
    {
        this._data = [roomName, roomDesc, modelName, categoryId, maxVisitors, tradeType, scOnly]; // scOnly: Solana Hotel SC Members Only
    }

    public getMessageArray()
    {
        return this._data;
    }

    public dispose(): void
    {
        return;
    }
}
