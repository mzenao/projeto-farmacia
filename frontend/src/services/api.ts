import axios from 'axios'

export interface Category {
	id: number
	name: string
	description: string | null
	created_at: string
	updated_at: string
}

export interface Supplier {
	id: number
	name: string
	document: string | null
	email: string | null
	phone: string | null
	created_at: string
	updated_at: string
}

export interface Product {
	id: number
	category_id: number
	supplier_id: number | null
	name: string
	barcode: string | null
	description: string | null
	cost_price: string
	sale_price: string
	stock_quantity: number
	minimum_stock: number
	expiration_date: string | null
	requires_prescription: boolean
	is_active: boolean
	created_at: string
	updated_at: string
	category?: Category
	supplier?: Supplier | null
}

export interface StockMovement {
	id: number
	product_id: number
	type: 'entry' | 'exit'
	quantity: number
	reason: string | null
	created_at: string
	updated_at: string
	product?: Product
}

export interface SaleItem {
	id: number
	sale_id: number
	product_id: number
	stock_movement_id: number | null
	quantity: number
	unit_price: string
	total_price: string
	created_at: string
	updated_at: string
	product?: Product
}

export interface Sale {
	id: number
	customer_name: string | null
	payment_method: 'cash' | 'card' | 'pix' | 'other' | null
	total_amount: string
	created_at: string
	updated_at: string
	items?: SaleItem[]
}

export interface DocumentValidation {
	document: string | null
	type: 'cpf' | 'cnpj' | null
	valid: boolean
}

export interface CategoryPayload {
	name: string
	description: string | null
}

export interface SupplierPayload {
	name: string
	document: string | null
	email: string | null
	phone: string | null
}

export interface ProductPayload {
	category_id: number
	supplier_id: number | null
	name: string
	barcode: string | null
	description: string | null
	cost_price: number
	sale_price: number
	stock_quantity: number
	minimum_stock: number
	expiration_date: string | null
	requires_prescription: boolean
	is_active: boolean
}

export interface StockMovementPayload {
	product_id: number
	type: 'entry' | 'exit'
	quantity: number
	reason: string | null
}

export interface SalePayload {
	customer_name: string | null
	payment_method: 'cash' | 'card' | 'pix' | 'other' | null
	items: Array<{
		product_id: number
		quantity: number
	}>
}

const api = axios.create({
	baseURL: import.meta.env.VITE_API_BASE_URL ?? '/api',
	headers: {
		Accept: 'application/json',
	},
})

function getMessage(error: unknown): string {
	if (axios.isAxiosError(error)) {
		const responseMessage =
			(error.response?.data as { message?: string } | undefined)?.message ??
			error.message

		return responseMessage || 'Não foi possível concluir a operação.'
	}

	if (error instanceof Error) {
		return error.message
	}

	return 'Não foi possível concluir a operação.'
}

export function parseApiError(error: unknown): string {
	return getMessage(error)
}

export async function listCategories(): Promise<Category[]> {
	return (await api.get<Category[]>('/categories')).data
}

export async function createCategory(payload: CategoryPayload): Promise<Category> {
	return (await api.post<Category>('/categories', payload)).data
}

export async function updateCategory(id: number, payload: CategoryPayload): Promise<Category> {
	return (await api.put<Category>(`/categories/${id}`, payload)).data
}

export async function deleteCategory(id: number): Promise<void> {
	await api.delete(`/categories/${id}`)
}

export async function listSuppliers(): Promise<Supplier[]> {
	return (await api.get<Supplier[]>('/suppliers')).data
}

export async function createSupplier(payload: SupplierPayload): Promise<Supplier> {
	return (await api.post<Supplier>('/suppliers', payload)).data
}

export async function updateSupplier(id: number, payload: SupplierPayload): Promise<Supplier> {
	return (await api.put<Supplier>(`/suppliers/${id}`, payload)).data
}

export async function deleteSupplier(id: number): Promise<void> {
	await api.delete(`/suppliers/${id}`)
}

export async function listProducts(): Promise<Product[]> {
	return (await api.get<Product[]>('/products')).data
}

export async function createProduct(payload: ProductPayload): Promise<Product> {
	return (await api.post<Product>('/products', payload)).data
}

export async function updateProduct(id: number, payload: ProductPayload): Promise<Product> {
	return (await api.put<Product>(`/products/${id}`, payload)).data
}

export async function deleteProduct(id: number): Promise<void> {
	await api.delete(`/products/${id}`)
}

export async function listStockMovements(): Promise<StockMovement[]> {
	return (await api.get<StockMovement[]>('/stock-movements')).data
}

export async function createStockMovement(
	payload: StockMovementPayload,
): Promise<StockMovement> {
	return (await api.post<StockMovement>('/stock-movements', payload)).data
}

export async function listSales(): Promise<Sale[]> {
	return (await api.get<Sale[]>('/sales')).data
}

export async function createSale(payload: SalePayload): Promise<Sale> {
	return (await api.post<Sale>('/sales', payload)).data
}

export async function validateDocument(document: string): Promise<DocumentValidation> {
	return (await api.post<DocumentValidation>('/documents/validate', { document })).data
}
