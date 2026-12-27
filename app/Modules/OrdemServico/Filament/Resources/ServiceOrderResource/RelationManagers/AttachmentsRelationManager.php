<?php

namespace App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource\RelationManagers;

use App\Modules\Core\Models\Attachment;
use App\Modules\Core\Services\AttachmentService;
use App\Modules\OrdemServico\Models\ServiceOrder;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AttachmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'attachments';

    /**
     * @var list<string>
     */
    protected const ACCEPTED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/xml',
        'text/xml',
        'text/plain',
        'text/csv',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return 'Anexos';
    }

    public function form(Schema $schema): Schema
    {
        return $schema;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('original_name')
                    ->label('Arquivo')
                    ->wrap(),
                Tables\Columns\TextColumn::make('mime_type')
                    ->label('Tipo')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('size')
                    ->label('Tamanho')
                    ->formatStateUsing(fn (int|string $state): string => $this->formatSize((int) $state)),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Enviado em')
                    ->dateTime('d/m/Y H:i'),
            ])
            ->headerActions([
                Action::make('upload')
                    ->label('Anexar arquivo')
                    ->icon('heroicon-o-paper-clip')
                    ->visible(fn (): bool => $this->canManageAttachments())
                    ->schema([
                        Forms\Components\FileUpload::make('path')
                            ->label('Arquivo')
                            ->disk('local')
                            ->directory(fn (): string => $this->attachmentDirectory())
                            ->storeFileNamesIn('original_name')
                            ->acceptedFileTypes(self::ACCEPTED_MIME_TYPES)
                            ->maxSize(10240)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        abort_unless($this->canManageAttachments(), 403);

                        $path = $data['path'] ?? null;
                        if (is_array($path)) {
                            $path = reset($path);
                        }

                        $originalName = $data['original_name'] ?? null;
                        if (is_array($originalName)) {
                            $originalName = reset($originalName);
                        }

                        app(AttachmentService::class)->registerStoredFile(
                            $this->order(),
                            (string) $path,
                            is_string($originalName) && $originalName !== ''
                                ? $originalName
                                : basename((string) $path),
                            auth()->user(),
                        );

                        Notification::make()
                            ->title('Anexo adicionado')
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('Baixar')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (Attachment $record): string => route('attachments.download', $record))
                    ->openUrlInNewTab(),
                DeleteAction::make()
                    ->visible(fn (): bool => $this->canManageAttachments())
                    ->using(function (Attachment $record): bool {
                        app(AttachmentService::class)->delete($record);

                        return true;
                    }),
            ]);
    }

    protected function order(): ServiceOrder
    {
        /** @var ServiceOrder $order */
        $order = $this->getOwnerRecord();

        return $order;
    }

    protected function attachmentDirectory(): string
    {
        $order = $this->order();

        return sprintf('attachments/%s/service-orders/%s', $order->company_id, $order->getKey());
    }

    protected function canManageAttachments(): bool
    {
        return (bool) auth()->user()?->can('create', Attachment::class);
    }

    protected function formatSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return $bytes.' B';
    }
}
