import { Badge } from '@ordenes/components/badge';
import { esUrgente } from '@ordenes/utils/format';

// Criticidad de una orden: urgente en rojo, el resto en ámbar.
export default function CriticidadBadge({ criticidad }) {
    if (!criticidad) return null;
    if (esUrgente(criticidad)) return <Badge variant="destructive">{criticidad}</Badge>;
    return <Badge className="bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">{criticidad}</Badge>;
}
