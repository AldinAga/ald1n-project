// MOBILE_SHIPMENT_QUICK_ACTIONS
// Brzo slanje i isporuka iz spiska. @author Ald1n <https://ald1n.com>
import { useRef, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { router } from 'expo-router';

import { ActionSheet, type SheetAction } from '@/components/ui/action-sheet';
import { useAppFeedback } from '@/components/ui/app-feedback';
import { TextField } from '@/components/ui/text-field';
import { adminQueryKeys } from '@/features/admin/admin-query-keys';
import {
  apiAdminOrders,
  type AdminOrderDetailRecord,
  type AdminOrderDetailResponse,
  type AdminOrderDetailValue,
} from '@/features/admin/orders-admin-api';
import { localDateTimeNow } from '@/features/admin/orders-admin-actions';
import { ApiError } from '@/lib/api/client';
import { friendlyApiErrorMessage } from '@/lib/api/error-message';

export type QuickOrderTarget = { kind: 'ship' | 'deliver'; orderId: number; orderNumber: string };

function record(value: AdminOrderDetailValue | undefined): AdminOrderDetailRecord {
  return value && typeof value === 'object' && !Array.isArray(value) ? value : {};
}

// Server za prazna polja šalje crticu.
function text(source: AdminOrderDetailRecord, key: string): string {
  const value = source[key];
  return typeof value === 'string' && value !== '—' ? value.trim() : '';
}

function view(response: AdminOrderDetailResponse) {
  const order = record(response.data.order);
  const shipment = record(response.data.shipment);
  const couriers = (Array.isArray(response.data.couriers) ? response.data.couriers : []).map(record);
  const courier = couriers.find((item) => item.is_default === true) ?? couriers[0] ?? {};
  return {
    order,
    actions: record(response.data.actions),
    returned: shipment.is_returned === true,
    version: text(order, 'order_version_token'),
    courierId: Number(courier.id) || 0,
    courierName: text(courier, 'name'),
    recipient: text(order, 'shipping_full_name') || 'Kupac',
    phone: text(order, 'shipping_phone'),
  };
}

export function AdminOrderQuickActions({ target, onClose }: { target: QuickOrderTarget | null; onClose: () => void }) {
  const client = useQueryClient();
  const feedback = useAppFeedback();
  const [tracking, setTracking] = useState<{ orderId: number; value: string }>({ orderId: 0, value: '' });
  // Dugmad prosleđuju svaki dodir; ref zaključava odmah, pre sledećeg rendera.
  const locked = useRef(false);
  const orderId = target?.orderId ?? 0;

  const detail = useQuery({
    queryKey: adminQueryKeys.adminOrder(orderId),
    queryFn: () => apiAdminOrders.detail(orderId),
    enabled: target !== null,
    staleTime: 0,
  });
  const current = detail.data && !detail.isFetching && !detail.isError ? view(detail.data) : null;
  const trackingValue = tracking.orderId === orderId ? tracking.value : '';

  const mutation = useMutation({
    mutationFn: async (input: { target: QuickOrderTarget; shown: ReturnType<typeof view>; tracking: string }) => {
      const id = input.target.orderId;
      if (input.target.kind === 'ship') {
        await apiAdminOrders.shipment(id, {
          order_version_token: input.shown.version,
          shipment_method: 'courier',
          courier_service_id: input.shown.courierId,
          shipped_at: localDateTimeNow(),
          recipient_name: input.shown.recipient,
          recipient_phone: input.shown.phone || null,
          tracking_number: input.tracking,
        });
        return;
      }
      // Ruta za isporuku ne proverava verziju, pa je poredimo ovde pre slanja.
      const latest = await apiAdminOrders.detail(id);
      if (view(latest).version !== input.shown.version) throw new ApiError(409, { message: 'Porudžbina je izmenjena.' });
      await apiAdminOrders.completeWithDefaults(id);
    },
    onSuccess: (_result, input) => {
      feedback.notify({
        tone: 'success',
        title: input.target.kind === 'ship' ? 'Slanje pošiljke je evidentirano' : 'Isporuka je potvrđena',
        message: input.target.orderNumber,
      });
      onClose();
    },
    onError: (error) => {
      feedback.notify({
        tone: 'danger',
        title: 'Akcija nije uspela',
        message: error instanceof ApiError && error.status === 409
          ? 'Porudžbina je u međuvremenu promenjena. Podaci su osveženi, proveri ih pa ponovi.'
          : friendlyApiErrorMessage(error, 'Server je odbio izmenu. Proveri stanje porudžbine.'),
      });
    },
    onSettled: async () => {
      await client.invalidateQueries({ queryKey: adminQueryKeys.adminOrdersRoot() });
      locked.current = false;
    },
  });

  if (!target) return null;

  const ship = target.kind === 'ship';
  const blocked = !current ? null
    : current.actions[ship ? 'shipment' : 'complete'] !== true ? 'Server trenutno ne dozvoljava ovu radnju.'
    : ship && !current.courierId ? 'Nema aktivne kurirske službe. Otvori više opcija.'
    : !ship && current.returned ? 'Pošiljka je vraćena. Otvori porudžbinu.'
    : null;

  let message = detail.isError ? friendlyApiErrorMessage(detail.error, 'Porudžbina nije učitana.') : 'Učitavanje porudžbine…';
  if (current) {
    if (blocked) message = blocked;
    else if (ship) message = `Kurir: ${current.courierName}. Primalac: ${current.recipient}.`;
    else {
      const open = Number(current.order.remaining_rsd) > 0;
      const remaining = text(current.order, 'remaining_rsd_display');
      message = `Iznos: ${text(current.order, 'subtotal_rsd_display')}. Izdaje se faktura.`;
      if (text(current.order, 'payment_method') === 'cash_on_delivery') {
        if (open) message += ` Pouzeće: upisuje se uplata ${remaining}.`;
      } else if (open) message += ` Dug ${remaining} ostaje otvoren.`;
    }
  }

  const submit = () => {
    if (!current || blocked || locked.current) return;
    if (ship && !trackingValue.trim()) {
      feedback.notify({ tone: 'danger', title: 'Proveri unos', message: 'Unesi broj za praćenje.' });
      return;
    }
    locked.current = true;
    mutation.mutate({ target, shown: current, tracking: trackingValue.trim() });
  };

  const actions: SheetAction[] = [
    {
      key: 'confirm',
      label: mutation.isPending ? 'Obrada…' : ship ? 'Potvrdi slanje' : 'Potvrdi isporuku',
      disabled: !current || blocked !== null || mutation.isPending,
    },
    ...(ship ? [{ key: 'more', label: 'Više opcija' }] : []),
  ];

  return (
    <ActionSheet
      visible
      title={`${ship ? 'Pošalji' : 'Isporučeno'}: ${target.orderNumber}`}
      message={message}
      actions={actions}
      onClose={onClose}
      onSelect={(key) => {
        if (key === 'confirm') return submit();
        onClose();
        router.push({ pathname: '/admin/orders/[id]', params: { id: String(target.orderId) } });
      }}
    >
      {ship ? (
        <TextField
          label="Broj za praćenje"
          value={trackingValue}
          onChangeText={(value) => setTracking({ orderId, value })}
          autoCapitalize="characters"
          autoFocus
        />
      ) : null}
    </ActionSheet>
  );
}
