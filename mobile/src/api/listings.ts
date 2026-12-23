import { Platform } from 'react-native';

import { api } from './client';
import { ApiEnvelope, Listing, ListingCategory, ListingStatus, NewListing, Paginated } from './types';

export interface ListingQuery {
  search?: string;
  category?: ListingCategory | null;
  mine?: boolean;
}

export async function fetchListings({ search, category, mine }: ListingQuery): Promise<Listing[]> {
  const { data } = await api.get<Paginated<Listing>>('/listings', {
    params: {
      search: search || undefined,
      category: category || undefined,
      mine: mine ? 1 : undefined,
    },
  });

  return data.data;
}

export async function fetchListing(id: number): Promise<Listing> {
  const { data } = await api.get<ApiEnvelope<Listing>>(`/listings/${id}`);

  return data.data;
}

export async function createListing(payload: NewListing): Promise<Listing> {
  const { data } = await api.post<ApiEnvelope<Listing>>('/listings', payload);

  return data.data;
}

export async function setListingStatus(id: number, status: Exclude<ListingStatus, 'sold'>): Promise<Listing> {
  const { data } = await api.patch<ApiEnvelope<Listing>>(`/listings/${id}`, { status });

  return data.data;
}

export async function markListingSold(id: number, buyerId: number): Promise<Listing> {
  const { data } = await api.post<ApiEnvelope<Listing>>(`/listings/${id}/sold`, { buyer_id: buyerId });

  return data.data;
}

export async function deleteListing(id: number): Promise<void> {
  await api.delete(`/listings/${id}`);
}

/** Sends one photo from the phone. `uri` comes from pickPhotos. */
export async function addListingPhoto(id: number, uri: string): Promise<Listing> {
  const form = new FormData();

  if (Platform.OS === 'web') {
    form.append('photo', await (await fetch(uri)).blob(), 'photo.jpg');
  } else {
    // React Native reads the file itself when it gets an address instead of the content.
    form.append('photo', { uri, name: 'photo.jpg', type: 'image/jpeg' } as unknown as Blob);
  }

  const { data } = await api.post<ApiEnvelope<Listing>>(`/listings/${id}/photos`, form, {
    headers: { 'Content-Type': 'multipart/form-data' },
    timeout: 60000,
  });

  return data.data;
}

export async function removeListingPhoto(id: number, photoId: number): Promise<Listing> {
  const { data } = await api.delete<ApiEnvelope<Listing>>(`/listings/${id}/photos/${photoId}`);

  return data.data;
}

export async function rateSeller(id: number, stars: number): Promise<void> {
  await api.post(`/listings/${id}/rating`, { stars });
}
